<?php

namespace Tests\Feature;

use App\Models\InkubisFormalEvaluation;
use App\Models\InkubisProgram;
use App\Models\InkubisStage;
use App\Models\InkubisTenant;
use App\Models\User;
use App\Support\FormalEvaluationTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FormalEvaluationFlowTest extends TestCase
{
    use RefreshDatabase;

    private InkubisProgram $program;
    private InkubisTenant $tenant;
    private User $tenantUser;
    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('google');

        $stage = new InkubisStage;
        $stage->forceFill(['tahapan_inkubasi' => 'Masa-Inkubasi', 'deskripsi' => 'Pembinaan'])->save();
        $this->program = new InkubisProgram;
        $this->program->forceFill(['tahapan_inkubasi_id' => $stage->id, 'nama_program' => 'Program Evaluasi', 'deskripsi' => 'Program', 'tanggal_penyelenggaraan' => now(), 'pra_kewirausahaan' => false])->save();
        $this->tenantUser = User::factory()->create(['role' => 'tenant']);
        $this->tenant = new InkubisTenant;
        $this->tenant->forceFill(['user_id' => $this->tenantUser->id, 'inkubis_program_id' => $this->program->id, 'nama_tenant' => 'Usaha Evaluasi', 'jenis_produk' => 'Makanan & Minuman', 'deskripsi' => 'Tenant untuk pengujian evaluasi formal.'])->save();
        $this->superAdmin = User::factory()->create(['role' => 'super_admin']);
    }

    public function test_formal_evaluation_can_be_opened_filled_revised_and_finalized(): void
    {
        $this->actingAs($this->superAdmin)->post(route('admin.evaluations.store'), [
            'program_id' => $this->program->id,
            'tenant_id' => $this->tenant->id,
            'template_key' => 'financial',
            'phase' => 'Pascainkubasi 2026',
            'baseline_start' => '2026-01-01',
            'baseline_end' => '2026-03-31',
            'evaluation_start' => '2026-10-01',
            'evaluation_end' => '2026-12-31',
        ])->assertSessionHasNoErrors();

        $evaluation = InkubisFormalEvaluation::firstOrFail();
        $this->assertSame('draft', $evaluation->status);
        $this->assertSame('financial', $evaluation->template_key);

        $this->actingAs($this->tenantUser)->get(route('tenant.evaluations.index'))
            ->assertInertia(fn (Assert $page) => $page->component('Tenant/Evaluations/Index')->has('evaluations', 1));

        $answers = FormalEvaluationTemplate::answers('financial');
        $answers['turnover_baseline'] = 15000000;
        $answers['turnover_evaluation'] = 22000000;
        $answers['turnover_result'] = 'Meningkat';

        $this->put(route('tenant.evaluations.update', $evaluation), [
            'answers' => $answers,
            'main_findings' => 'Omzet meningkat dan pencatatan lebih teratur.',
            'obstacles' => 'Harga bahan baku berubah.',
            'follow_up' => 'Menambah pemasok dan memperkuat pencatatan.',
            'conclusion' => null,
        ])->assertSessionHasNoErrors();

        $this->post(route('formal-evaluations.evidences.store', $evaluation), [
            'section_key' => 'turnover',
            'label' => 'Rekap omzet',
            'file' => UploadedFile::fake()->create('rekap-omzet.pdf', 20, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $evidence = $evaluation->evidences()->firstOrFail();
        Storage::disk('google')->assertExists($evidence->path);

        $this->post(route('tenant.evaluations.submit', $evaluation))->assertSessionHasNoErrors();
        $this->assertSame('submitted', $evaluation->fresh()->status);

        $this->actingAs($this->superAdmin)->patch(route('admin.evaluations.review', $evaluation), [
            'status' => 'revision',
            'review_notes' => 'Tambahkan keterangan periode omzet.',
            'conclusion' => null,
        ])->assertSessionHasNoErrors();
        $this->assertSame('revision', $evaluation->fresh()->status);

        $this->actingAs($this->tenantUser)->post(route('tenant.evaluations.submit', $evaluation))->assertSessionHasNoErrors();
        $this->actingAs($this->superAdmin)->patch(route('admin.evaluations.review', $evaluation), [
            'status' => 'finalized',
            'review_notes' => null,
            'conclusion' => 'Usaha menunjukkan pertumbuhan dan siap dimonitor pada periode berikutnya.',
        ])->assertSessionHasNoErrors();

        $final = $evaluation->fresh();
        $this->assertSame('finalized', $final->status);
        $this->assertSame($this->superAdmin->id, $final->reviewed_by);
        $this->assertNotNull($final->finalized_at);
    }

    public function test_other_tenant_cannot_open_an_evaluation(): void
    {
        $evaluation = InkubisFormalEvaluation::create([
            'inkubis_program_id' => $this->program->id,
            'inkubis_tenant_id' => $this->tenant->id,
            'template_key' => 'network',
            'phase' => 'Pascainkubasi',
            'evaluation_start' => now(),
            'status' => 'draft',
        ]);
        $outsider = User::factory()->create(['role' => 'tenant']);
        $otherTenant = new InkubisTenant;
        $otherTenant->forceFill(['user_id' => $outsider->id, 'inkubis_program_id' => $this->program->id, 'nama_tenant' => 'Usaha Lain', 'jenis_produk' => 'Kimia', 'deskripsi' => 'Tenant lain.'])->save();

        $this->actingAs($outsider)->get(route('tenant.evaluations.show', $evaluation))->assertForbidden();
    }
}
