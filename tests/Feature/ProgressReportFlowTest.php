<?php

namespace Tests\Feature;

use App\Models\InkubisProgram;
use App\Models\InkubisProgressReport;
use App\Models\InkubisStage;
use App\Models\InkubisTenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProgressReportFlowTest extends TestCase
{
    use RefreshDatabase;

    private InkubisProgram $program;
    private InkubisTenant $tenant;
    private User $tenantUser;
    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('google');
        $stage = new InkubisStage;
        $stage->forceFill(['tahapan_inkubasi' => 'Masa-Inkubasi', 'deskripsi' => 'Pembinaan'])->save();
        $this->program = new InkubisProgram;
        $this->program->forceFill(['tahapan_inkubasi_id' => $stage->id, 'nama_program' => 'Program Uji', 'deskripsi' => 'Program', 'tanggal_penyelenggaraan' => now(), 'pra_kewirausahaan' => false])->save();
        foreach ([['Omzet', 'currency', 'Rp'], ['Kapasitas produksi', 'number', 'unit']] as $index => [$name, $type, $unit]) {
            $this->program->progressIndicators()->create(['name' => $name, 'category' => 'Usaha', 'input_type' => $type, 'unit' => $unit, 'direction' => 'increase', 'weight' => 50, 'sort_order' => $index + 1, 'active' => true]);
        }
        $this->tenantUser = User::factory()->create(['role' => 'tenant']);
        $this->tenant = new InkubisTenant;
        $this->tenant->forceFill(['user_id' => $this->tenantUser->id, 'inkubis_program_id' => $this->program->id, 'nama_tenant' => 'Usaha Tenant', 'jenis_produk' => 'Makanan & Minuman', 'deskripsi' => 'Usaha tenant untuk pengujian laporan perkembangan.'])->save();
        $this->staff = User::factory()->create(['role' => 'staff']);
        $this->program->staffMembers()->attach($this->staff->id);
    }

    private function payload(): array
    {
        return [
            'period_type' => 'monthly',
            'period_start' => now()->startOfMonth()->toDateString(),
            'achievement_summary' => 'Penjualan dan produksi meningkat.',
            'obstacles' => 'Pasokan bahan baku terbatas.',
            'next_plan' => 'Menambah pemasok dan promosi.',
            'values' => $this->program->progressIndicators->map(fn ($indicator, $index) => [
                'indicator_id' => $indicator->id,
                'target' => $index ? 100 : 10000000,
                'actual' => $index ? 80 : 8000000,
                'notes' => 'Bukti pencapaian tersedia.',
            ])->all(),
        ];
    }

    public function test_tenant_report_evidence_and_staff_validation_flow(): void
    {
        $this->actingAs($this->tenantUser)->post(route('tenant.progress.store'), $this->payload())->assertSessionHasNoErrors();
        $report = InkubisProgressReport::firstOrFail();
        $this->assertSame('draft', $report->status);
        $this->assertCount(2, $report->values);

        $this->post(route('tenant.progress.evidences.store', $report), [
            'file' => UploadedFile::fake()->create('laporan.pdf', 20, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $evidence = $report->evidences()->firstOrFail();
        $this->assertStringStartsWith('Program Uji/04 Laporan Tenant/'.$this->tenant->id.'-usaha-tenant/', $evidence->path);
        Storage::disk('google')->assertExists($evidence->path);

        $this->post(route('tenant.progress.submit', $report))->assertSessionHasNoErrors();
        $this->assertSame('submitted', $report->fresh()->status);

        $this->actingAs($this->staff)->patch(route('staff.progress-reports.validate', [$this->program, $this->tenant, $report]), [
            'status' => 'validated', 'notes' => 'Data sesuai bukti.',
        ])->assertSessionHasNoErrors();
        $validatedReport = $report->fresh();
        $this->assertSame('validated', $validatedReport->status);
        $this->assertSame($this->staff->id, $validatedReport->validated_by);
    }

    public function test_unassigned_staff_cannot_validate_report(): void
    {
        $this->actingAs($this->tenantUser)->post(route('tenant.progress.store'), $this->payload());
        $report = InkubisProgressReport::firstOrFail();
        $this->post(route('tenant.progress.submit', $report));
        $outsider = User::factory()->create(['role' => 'staff']);

        $this->actingAs($outsider)->patch(route('staff.progress-reports.validate', [$this->program, $this->tenant, $report]), [
            'status' => 'validated', 'notes' => null,
        ])->assertForbidden();
    }

    public function test_admin_monitoring_returns_tenant_summary_and_indicators(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($this->tenantUser)->post(route('tenant.progress.store'), $this->payload());

        $this->actingAs($admin)->get(route('admin.monitoring.index', ['program' => $this->program->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Monitoring')
                ->has('indicators', 2)
                ->has('tenants', 1)
                ->where('tenants.0.name', 'Usaha Tenant'));
    }
}
