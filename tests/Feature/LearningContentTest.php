<?php

namespace Tests\Feature;

use App\Models\LearningClassical;
use App\Models\LearningMaterial;
use App\Models\LearningStage;
use App\Models\LearningSubmaterial;
use App\Models\User;
use Database\Seeders\LearningContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LearningContentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(LearningContentSeeder::class);
        $this->admin = User::factory()->create(['role' => 'super_admin']);
    }

    public function test_curriculum_seeder_is_idempotent_and_creates_submaterials_for_every_stage(): void
    {
        $this->seed(LearningContentSeeder::class);

        $this->assertDatabaseCount('learning_stages', 3);
        $this->assertDatabaseCount('learning_classicals', 9);
        $this->assertDatabaseCount('learning_materials', 20);
        $this->assertDatabaseCount('learning_submaterials', 20);
        $this->assertDatabaseCount('learning_lessons', 44);
        $this->assertSame(0, LearningMaterial::query()->where('is_published', true)->count());
        $this->assertSame(0, LearningSubmaterial::query()->where('is_published', true)->count());

        foreach (['pra-inkubasi', 'inkubasi', 'pasca-inkubasi'] as $slug) {
            $this->assertTrue(LearningStage::query()->where('slug', $slug)
                ->whereHas('classicals.materials.submaterials')->exists());
        }
    }

    public function test_incubation_classical_one_matches_the_eight_client_question_topics(): void
    {
        $this->assertSame([
            'Business Model Canvas (BMC) untuk IKM',
            'Penguatan Branding Dasar dan Identitas Produk IKM',
            'SOP Dasar Produksi dan Alur Kerja Produksi IKM',
            'Membuat Kemasan Produk yang Menarik dan Label Dasar',
            'Manajemen Stok Bahan Baku dan Persediaan IKM',
            'Pengembangan Produk dan Inovasi Produk IKM',
            'Manajemen Keuangan, HPP dan Penetapan Harga Jual IKM',
            'Sumber Daya Manusia yang Mendukung Operasional IKM',
        ], LearningClassical::query()
            ->whereHas('stage', fn ($query) => $query->where('slug', 'inkubasi'))
            ->where('sort_order', 1)
            ->firstOrFail()
            ->materials()
            ->pluck('title')
            ->all());
    }

    public function test_only_super_admin_can_manage_learning_content(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user']))->get('/kelola-materi')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'tenant']))->get('/kelola-materi')->assertForbidden();
        $this->actingAs($this->admin)->get('/kelola-materi')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/KelolaMateri')
            ->has('stages', 1)
            ->where('stages.0.slug', 'inkubasi')
            ->has('stages.0.classicals', 3)
            ->where('stages.0.classicals.0.name', 'Klasikal 1')
            ->where('stages.0.classicals.1.name', 'Klasikal 2')
            ->where('stages.0.classicals.2.name', 'Klasikal 3'));
    }

    public function test_admin_management_rejects_content_outside_incubation(): void
    {
        $incubationStage = LearningStage::query()->where('slug', 'inkubasi')->firstOrFail();
        $this->actingAs($this->admin)->post('/kelola-materi/klasikal', [
            'learning_stage_id' => $incubationStage->id,
            'name' => 'Klasikal 4',
        ])->assertNotFound();

        $preIncubationClassical = LearningClassical::query()
            ->whereHas('stage', fn ($query) => $query->where('slug', 'pra-inkubasi'))
            ->firstOrFail();

        $this->actingAs($this->admin)->post('/kelola-materi/materi', [
            'learning_classical_id' => $preIncubationClassical->id,
            'title' => 'Materi di tahap yang salah',
        ])->assertNotFound();

        $this->assertDatabaseMissing('learning_materials', ['title' => 'Materi di tahap yang salah']);
    }

    public function test_admin_can_add_material_and_submaterial_as_drafts(): void
    {
        $classical = LearningClassical::query()
            ->whereHas('stage', fn ($query) => $query->where('slug', 'inkubasi'))
            ->firstOrFail();
        $this->actingAs($this->admin)->post('/kelola-materi/materi', [
            'learning_classical_id' => $classical->id,
            'title' => 'Materi Tambahan',
        ])->assertSessionHasNoErrors();

        $material = LearningMaterial::query()->where('title', 'Materi Tambahan')->firstOrFail();
        $this->assertFalse($material->is_published);
        $this->assertCount(0, $material->submaterials);

        $this->post('/kelola-materi/submateri', [
            'learning_material_id' => $material->id,
            'title' => 'Submateri Pertama',
        ])->assertSessionHasNoErrors();

        $submaterial = $material->submaterials()->where('title', 'Submateri Pertama')->firstOrFail();
        $this->assertFalse($submaterial->is_published);
        $this->assertCount(0, $submaterial->lessons);
    }

    public function test_simplified_admin_forms_create_material_heading_then_published_video_subchapter(): void
    {
        $classical = LearningClassical::query()
            ->whereHas('stage', fn ($query) => $query->where('slug', 'inkubasi'))
            ->orderBy('sort_order')
            ->firstOrFail();

        $this->actingAs($this->admin)->post('/kelola-materi/materi', [
            'learning_classical_id' => $classical->id,
            'title' => 'Pengelolaan Modal',
        ])->assertSessionHasNoErrors();

        $material = LearningMaterial::query()->where('title', 'Pengelolaan Modal')->firstOrFail();
        $this->assertFalse($material->is_published);
        $this->assertCount(0, $material->submaterials);

        $this->post('/kelola-materi/submateri', [
            'learning_material_id' => $material->id,
            'title' => 'Menghitung Modal Kerja',
            'drive_url' => 'https://drive.google.com/file/d/video-modal-kerja/view',
        ])->assertSessionHasNoErrors();

        $submaterial = $material->submaterials()->where('title', 'Menghitung Modal Kerja')->firstOrFail();
        $this->assertTrue($submaterial->is_published);
        $this->assertTrue($material->fresh()->is_published);
        $this->assertSame(1, $submaterial->sort_order);
        $this->assertSame('https://drive.google.com/file/d/video-modal-kerja/view', $submaterial->lessons()->firstOrFail()->drive_url);

        $this->patch('/kelola-materi/materi/'.$material->id, [
            'learning_classical_id' => $classical->id,
            'title' => 'Pengelolaan Modal Usaha',
            'description' => null,
            'is_published' => true,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Pengelolaan Modal Usaha', $material->fresh()->title);
        $this->assertSame('https://drive.google.com/file/d/video-modal-kerja/view', $submaterial->lessons()->firstOrFail()->drive_url);
    }

    public function test_simplified_admin_forms_reject_drive_folder_links(): void
    {
        $classical = LearningClassical::query()
            ->whereHas('stage', fn ($query) => $query->where('slug', 'inkubasi'))
            ->firstOrFail();

        $this->actingAs($this->admin)->post('/kelola-materi/materi', [
            'learning_classical_id' => $classical->id,
            'title' => 'Link Folder Tidak Valid',
        ])->assertSessionHasNoErrors();

        $material = LearningMaterial::query()->where('title', 'Link Folder Tidak Valid')->firstOrFail();
        $this->post('/kelola-materi/submateri', [
            'learning_material_id' => $material->id,
            'title' => 'Sub-bab dengan folder',
            'drive_url' => 'https://drive.google.com/drive/folders/folder-video',
        ])->assertSessionHasErrors('drive_url');

        $this->assertDatabaseMissing('learning_submaterials', ['title' => 'Sub-bab dengan folder']);
    }

    public function test_submaterial_accepts_one_or_multiple_videos_and_normalizes_drive_links(): void
    {
        $submaterial = LearningSubmaterial::query()
            ->whereHas('material.classical.stage', fn ($query) => $query->where('slug', 'inkubasi'))
            ->firstOrFail();
        $basePayload = [
            'learning_material_id' => $submaterial->learning_material_id,
            'title' => $submaterial->title,
            'description' => 'Pembahasan singkat.',
            'is_published' => false,
        ];

        $this->actingAs($this->admin)->patch('/kelola-materi/submateri/'.$submaterial->id, $basePayload + [
            'lessons' => [[
                'title' => 'Video tunggal',
                'drive_url' => 'https://drive.google.com/open?id=video-satu',
            ]],
        ])->assertSessionHasNoErrors();

        $this->assertCount(1, $submaterial->fresh()->lessons);
        $this->assertSame('https://drive.google.com/file/d/video-satu/view', $submaterial->lessons()->first()->drive_url);

        $this->patch('/kelola-materi/submateri/'.$submaterial->id, $basePayload + [
            'lessons' => [
                ['id' => $submaterial->lessons()->first()->id, 'title' => 'Video pertama', 'drive_url' => 'https://drive.google.com/file/d/video-satu/view'],
                ['title' => 'Video kedua', 'drive_url' => 'https://drive.google.com/file/d/video-dua/view'],
                ['title' => 'Video ketiga', 'drive_url' => 'https://drive.google.com/file/d/video-tiga/view'],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Video pertama', 'Video kedua', 'Video ketiga'], $submaterial->fresh()->lessons()->pluck('title')->all());
    }

    public function test_publishing_requires_a_valid_video_on_a_published_submaterial(): void
    {
        $submaterial = LearningSubmaterial::query()
            ->whereHas('material.classical.stage', fn ($query) => $query->where('slug', 'inkubasi'))
            ->firstOrFail();
        $material = $submaterial->material;

        $this->actingAs($this->admin)->patch('/kelola-materi/submateri/'.$submaterial->id, [
            'learning_material_id' => $material->id,
            'title' => $submaterial->title,
            'description' => null,
            'is_published' => true,
            'lessons' => [['title' => 'Video', 'drive_url' => 'https://example.com/video']],
        ])->assertSessionHasErrors('lessons.0.drive_url');

        $this->patch('/kelola-materi/submateri/'.$submaterial->id, [
            'learning_material_id' => $material->id,
            'title' => $submaterial->title,
            'description' => null,
            'is_published' => true,
            'lessons' => [['title' => 'Video', 'drive_url' => 'https://drive.google.com/drive/folders/folder-video']],
        ])->assertSessionHasErrors('lessons.0.drive_url');

        $this->patch('/kelola-materi/submateri/'.$submaterial->id, [
            'learning_material_id' => $material->id,
            'title' => $submaterial->title,
            'description' => null,
            'is_published' => true,
            'lessons' => [['title' => 'Video', 'drive_url' => 'https://drive.google.com/file/d/video123/view']],
        ])->assertSessionHasNoErrors();

        $this->patch('/kelola-materi/materi/'.$material->id, [
            'learning_classical_id' => $material->learning_classical_id,
            'title' => $material->title,
            'description' => null,
            'is_published' => true,
        ])->assertSessionHasNoErrors();

        $this->assertTrue($submaterial->fresh()->is_published);
        $this->assertTrue($material->fresh()->is_published);
    }

    public function test_drafts_are_visible_to_admin_but_hidden_from_readers(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);
        $this->actingAs($tenant)->get('/materi-inkubasi/pra-inkubasi')->assertInertia(fn (Assert $page) => $page
            ->component('Learning/Show')
            ->where('bootcampFlow.enabled', false)
            ->has('stage.classicals', 0));

        $this->actingAs($this->admin)->get('/materi-inkubasi/pra-inkubasi')->assertInertia(fn (Assert $page) => $page
            ->where('canPreviewDrafts', true)
            ->has('stage.classicals', 3)
            ->has('stage.classicals.0.materials.0.submaterials'));
    }

    public function test_only_tenant_and_super_admin_read_published_stages(): void
    {
        foreach (['tenant', 'super_admin'] as $role) {
            $reader = User::factory()->create(['role' => $role]);
            foreach (['pra-inkubasi', 'inkubasi', 'pasca-inkubasi'] as $stage) {
                $this->actingAs($reader)->get('/materi-inkubasi/'.$stage)->assertOk();
            }
        }

        $candidate = User::factory()->create(['role' => 'user']);
        $this->actingAs($candidate)->get('/materi-inkubasi/pra-inkubasi')->assertForbidden();
    }

    public function test_move_and_delete_keep_submaterial_order_compact(): void
    {
        $material = LearningMaterial::query()
            ->whereHas('classical.stage', fn ($query) => $query->where('slug', 'inkubasi'))
            ->firstOrFail();
        $material->submaterials()->create([
            'title' => 'Submateri Kedua',
            'description' => null,
            'sort_order' => 2,
            'is_published' => false,
        ]);
        $first = $material->submaterials()->firstOrFail();
        $second = $material->submaterials()->where('sort_order', 2)->firstOrFail();

        $this->actingAs($this->admin)->patch('/kelola-materi/submateri/'.$second->id.'/urutan', ['direction' => 'up'])->assertSessionHasNoErrors();
        $this->assertSame(1, $second->fresh()->sort_order);
        $this->assertSame(2, $first->fresh()->sort_order);

        $deleteUrl = '/kelola-materi/submateri/'.$second->id;
        $this->delete($deleteUrl)->assertSessionHasNoErrors();
        $this->assertSame(
            range(1, $material->submaterials()->count()),
            $material->submaterials()->pluck('sort_order')->map(fn ($value) => (int) $value)->all()
        );

        $this->delete($deleteUrl)->assertRedirect()->assertSessionHasNoErrors();
    }

    public function test_reader_keeps_stored_classical_number_when_an_earlier_classical_is_hidden(): void
    {
        $classical = LearningClassical::query()
            ->whereHas('stage', fn ($query) => $query->where('slug', 'inkubasi'))
            ->where('sort_order', 2)
            ->firstOrFail();
        $material = $classical->materials()->create([
            'title' => 'Materi Klasikal 2',
            'description' => null,
            'sort_order' => 1,
            'is_published' => true,
        ]);
        $submaterial = $material->submaterials()->create([
            'title' => 'Submateri Klasikal 2',
            'description' => null,
            'sort_order' => 1,
            'is_published' => true,
        ]);
        $submaterial->lessons()->create([
            'learning_material_id' => $material->id,
            'title' => 'Video Klasikal 2',
            'description' => null,
            'drive_url' => 'https://drive.google.com/file/d/video-number/view',
            'sort_order' => 1,
        ]);
        $submaterial->update(['is_published' => true]);
        $material->update(['is_published' => true]);

        $reader = User::factory()->create(['role' => 'tenant']);
        $this->actingAs($reader)->get('/materi-inkubasi/inkubasi')->assertInertia(fn (Assert $page) => $page
            ->where('stage.classicals.0.sort_order', 2)
            ->where('stage.classicals.0.materials.0.sort_order', 1)
            ->where('stage.classicals.0.materials.0.submaterials.0.sort_order', 1)
            ->where('bootcampFlow.enabled', true)
            ->where('bootcampFlow.mode', 'configured')
            ->where('bootcampFlow.sequentialLockEnabled', true));
    }

    public function test_homepage_exposes_three_learning_stages_and_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('learningStages', 3));
        $this->get('/materi-inkubasi/pra-inkubasi')->assertRedirect(route('login'));
    }
}
