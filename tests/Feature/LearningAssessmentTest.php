<?php

namespace Tests\Feature;

use App\Models\LearningClassical;
use App\Models\LearningQuestionBank;
use App\Models\User;
use App\Support\LearningQuestionWord;
use Database\Seeders\LearningContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LearningAssessmentTest extends TestCase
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

    public function test_learning_admin_uses_one_page_with_three_tabs(): void
    {
        $this->actingAs($this->admin)->get('/kelola-materi')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/KelolaMateri')
            ->where('activeTab', 'materials')
            ->has('stages.0.classicals', 3));
        $this->get('/kelola-materi/bank-soal')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/KelolaMateri')
            ->where('activeTab', 'question-banks')
            ->has('questionBanks', 0));
        $this->get('/kelola-materi/pengaturan-tes')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/KelolaMateri')
            ->where('activeTab', 'assessment-settings'));

        $this->actingAs(User::factory()->create(['role' => 'tenant']))
            ->get('/kelola-materi/bank-soal')->assertForbidden();
    }

    public function test_admin_can_manage_bank_questions_and_activate_test_settings(): void
    {
        [$classical, $material] = $this->incubationMaterial();
        $this->actingAs($this->admin)->post('/kelola-materi/bank-soal', [
            'learning_classical_id' => $classical->id,
            'learning_material_id' => $material->id,
        ])->assertSessionHasNoErrors();

        $bank = LearningQuestionBank::query()->firstOrFail();
        $this->assertSame($material->title, $bank->name);
        $this->assertFalse(Schema::hasColumn('learning_question_banks', 'status'));

        $this->patch('/kelola-materi/materi/'.$material->id, [
            'learning_classical_id' => $classical->id,
            'title' => 'Perizinan BPOM Terbaru',
            'description' => null,
            'is_published' => false,
        ])->assertSessionHasNoErrors();
        $this->assertSame('Perizinan BPOM Terbaru', $bank->fresh()->name);

        $this->post('/kelola-materi/bank-soal', [
            'learning_classical_id' => $classical->id,
            'learning_material_id' => $material->id,
        ])->assertSessionHasErrors('learning_material_id');
        $this->post('/kelola-materi/bank-soal/'.$bank->id.'/soal', $this->questionPayload())
            ->assertSessionHasNoErrors();
        $question = $bank->questions()->firstOrFail();
        $this->assertSame('B', $question->correct_option);
        $this->assertNull($question->explanation);

        $this->patch('/kelola-materi/bank-soal/'.$bank->id, [
            'learning_classical_id' => $classical->id,
            'learning_material_id' => $material->id,
        ])->assertSessionHasNoErrors();

        $this->patch('/kelola-materi/pengaturan-tes/'.$material->id, $this->settingPayload([
            'pre_question_count' => 2,
            'post_question_count' => 2,
            'is_active' => true,
        ]))->assertSessionHasErrors(['pre_question_count', 'post_question_count']);

        $this->patch('/kelola-materi/pengaturan-tes/'.$material->id, $this->settingPayload([
            'pre_question_count' => 1,
            'post_question_count' => 1,
            'is_active' => true,
        ]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('learning_assessment_settings', [
            'learning_classical_id' => $classical->id,
            'learning_material_id' => $material->id,
            'passing_score' => 70,
            'is_active' => true,
        ]);

        $submaterial = $material->submaterials()->firstOrFail();
        $submaterial->lessons()->firstOrFail()->update(['drive_url' => 'https://drive.google.com/file/d/test-video/view']);
        $submaterial->update(['is_published' => true]);
        $material->update(['is_published' => true]);
        $this->actingAs(User::factory()->create(['role' => 'tenant']))
            ->get('/materi-inkubasi/inkubasi')
            ->assertInertia(fn (Assert $page) => $page
                ->where('stage.classicals.0.materials.0.assessment_setting.is_active', true));

        $this->actingAs($this->admin);
        $this->delete('/kelola-materi/soal/'.$question->id)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('learning_questions', ['id' => $question->id]);
        $this->assertDatabaseHas('learning_assessment_settings', [
            'learning_classical_id' => $classical->id,
            'learning_material_id' => $material->id,
            'is_active' => false,
        ]);
        $this->assertFalse(Schema::hasColumn('learning_assessment_settings', 'status'));
    }

    public function test_word_template_can_be_previewed_then_imported(): void
    {
        [$classical, $material] = $this->incubationMaterial();
        $bank = LearningQuestionBank::query()->create([
            'learning_classical_id' => $classical->id,
            'learning_material_id' => $material->id,
            'name' => 'Bank Impor',
        ]);

        $this->actingAs($this->admin)->get('/kelola-materi/template-soal')
            ->assertOk()
            ->assertDownload('Template-Bank-Soal-INBIS.docx');

        $path = app(LearningQuestionWord::class)->makeTemplate();
        try {
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($path));
            $documentXml = $zip->getFromName('word/document.xml');
            $zip->close();
            $this->assertStringNotContainsString('<w:tbl', $documentXml);
            $this->assertStringNotContainsString('Pembahasan', $documentXml);
            $this->assertStringContainsString('Pertanyaan:', $documentXml);
            $this->assertStringContainsString('Jawaban: B', $documentXml);

            $preview = $this->postJson('/kelola-materi/bank-soal/'.$bank->id.'/impor/pratinjau', [
                'file' => new UploadedFile(
                    $path,
                    'soal.docx',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    null,
                    true,
                ),
            ])->assertOk()->assertJsonPath('summary.valid', 1)->assertJsonPath('summary.invalid', 0);

            $questions = $preview->json('questions');
            $this->post('/kelola-materi/bank-soal/'.$bank->id.'/impor', compact('questions'))
                ->assertSessionHasNoErrors();
            $this->assertCount(1, $bank->fresh()->questions);
            $this->assertSame('Dokumen utama untuk mendaftarkan produk pangan ke BPOM adalah ...', $bank->questions()->first()->prompt);
            $this->assertNull($bank->questions()->first()->explanation);
            $this->assertFalse(Schema::hasColumn('learning_questions', 'usage'));
        } finally {
            @unlink($path);
        }
    }

    private function incubationMaterial(): array
    {
        $classical = LearningClassical::query()
            ->whereHas('stage', fn ($query) => $query->where('slug', 'inkubasi'))
            ->orderBy('sort_order')
            ->firstOrFail();

        return [$classical, $classical->materials()->firstOrFail()];
    }

    private function questionPayload(array $overrides = []): array
    {
        return array_merge([
            'prompt' => 'Dokumen utama dalam pengajuan BPOM adalah?',
            'option_a' => 'Foto usaha',
            'option_b' => 'Legalitas dan data produk',
            'option_c' => 'Rekening pribadi',
            'option_d' => 'Kartu anggota',
            'option_e' => 'Surat rekomendasi',
            'correct_option' => 'B',
            'is_active' => true,
        ], $overrides);
    }

    private function settingPayload(array $overrides = []): array
    {
        return array_merge([
            'pre_question_count' => 10,
            'post_question_count' => 10,
            'duration_minutes' => 30,
            'max_attempts' => 3,
            'passing_score' => 70,
            'randomize_questions' => true,
            'is_active' => false,
        ], $overrides);
    }
}
