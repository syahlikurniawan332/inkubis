<?php

namespace Tests\Feature;

use App\Models\InkubisProgram;
use App\Models\InkubisStage;
use App\Models\InkubisTenant;
use App\Models\PostIncubationPeriod;
use App\Models\PostIncubationReport;
use App\Models\TenantStageTransition;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PostIncubationReportingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private InkubisProgram $program;

    private InkubisTenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->admin = User::factory()->create(['role' => 'super_admin']);
        $stage = new InkubisStage;
        $stage->forceFill(['tahapan_inkubasi' => InkubisProgram::STAGE_POST_INCUBATION])->save();
        $this->program = new InkubisProgram;
        $this->program->forceFill([
            'tahapan_inkubasi_id' => $stage->id,
            'nama_program' => 'Program Alumni 2027',
            'deskripsi' => 'Program uji Pasca-Inkubasi',
            'tanggal_penyelenggaraan' => now(),
            'pra_kewirausahaan' => false,
        ])->save();
        $this->tenant = new InkubisTenant;
        $this->tenant->forceFill([
            'user_id' => User::factory()->create(['role' => 'tenant'])->id,
            'inkubis_program_id' => $this->program->id,
            'tahapan_inkubasi_id' => $stage->id,
            'nama_tenant' => 'Usaha Alumni',
            'jenis_produk' => 'Makanan & Minuman',
            'deskripsi' => 'Tenant Pasca-Inkubasi',
        ])->save();
    }

    public function test_admin_creates_period_and_tenant_page_is_locked_until_post_incubation(): void
    {
        $this->actingAs($this->admin)->get(route('admin.post-incubation.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/PostIncubation/Index')
                ->has('programs', 1)
                ->where('programs.0.postTenantCount', 1));

        $this->post(route('admin.post-incubation.periods.store'), [
            'programId' => $this->program->id,
            'name' => 'Triwulan I 2027',
            'startsOn' => '2027-01-01',
            'endsOn' => '2027-03-31',
            'dueOn' => '2027-04-10',
        ])->assertSessionHasNoErrors();

        $period = PostIncubationPeriod::firstOrFail();
        $this->assertTrue($period->is_active);
        $this->actingAs($this->tenant->user)->get(route('tenant.post-incubation.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tenant/PostIncubation/Index')
                ->where('periods.0.name', 'Triwulan I 2027')
                ->where('periods.0.report', null));

        $incubationStage = new InkubisStage;
        $incubationStage->forceFill(['tahapan_inkubasi' => InkubisProgram::STAGE_INCUBATION])->save();
        $incubationTenant = new InkubisTenant;
        $incubationTenant->forceFill([
            'user_id' => User::factory()->create(['role' => 'tenant'])->id,
            'inkubis_program_id' => $this->program->id,
            'tahapan_inkubasi_id' => $incubationStage->id,
            'nama_tenant' => 'Masih Inkubasi',
            'jenis_produk' => 'Kimia',
            'deskripsi' => 'Belum Pasca-Inkubasi',
        ])->save();

        $this->actingAs($incubationTenant->user)->get(route('tenant.post-incubation.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tenant/PostIncubation/Index')
                ->where('isEligible', false)
                ->where('currentStage', InkubisProgram::STAGE_INCUBATION)
                ->has('periods', 0)
                ->has('chartSeries', 0));

        $this->put(route('tenant.post-incubation.reports.save', $period), [
            'revenueAmount' => 1000000,
        ])->assertForbidden();
    }

    public function test_admin_creates_recurring_quarterly_schedule_for_two_years(): void
    {
        $this->actingAs($this->admin)->post(route('admin.post-incubation.periods.store'), [
            'programId' => $this->program->id,
            'frequency' => 'quarterly',
            'startsOn' => '2027-01-01',
            'endsOn' => '2028-12-31',
            'submissionGraceDays' => 10,
        ])->assertRedirect();

        $this->assertDatabaseCount('post_incubation_periods', 8);
        $this->assertDatabaseHas('post_incubation_periods', [
            'inkubis_program_id' => $this->program->id,
            'starts_on' => '2027-01-01 00:00:00',
            'ends_on' => '2027-03-31 00:00:00',
            'due_on' => '2027-04-10 00:00:00',
        ]);
        $this->assertDatabaseHas('post_incubation_periods', [
            'inkubis_program_id' => $this->program->id,
            'starts_on' => '2028-10-01 00:00:00',
            'ends_on' => '2028-12-31 00:00:00',
            'due_on' => '2029-01-10 00:00:00',
        ]);
    }

    public function test_report_moves_from_draft_to_revision_and_verified_chart(): void
    {
        $this->travelTo(Carbon::parse('2027-03-20 09:00:00'));

        $period = new PostIncubationPeriod;
        $period->forceFill([
            'inkubis_program_id' => $this->program->id,
            'name' => 'Triwulan I 2027',
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-03-31',
            'due_on' => '2027-04-10',
            'is_active' => true,
            'created_by' => $this->admin->id,
        ])->save();

        $this->actingAs($this->tenant->user)->put(route('tenant.post-incubation.reports.save', $period), [
            'revenueAmount' => 20000000,
            'productionQuantity' => 1000,
            'productionUnit' => 'unit',
            'soldQuantity' => 800,
            'employeeCount' => 4,
            'achievements' => 'Menambah reseller baru.',
            'obstacles' => 'Kapasitas produksi terbatas.',
            'assistanceNeeds' => 'Pendampingan produksi.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $report = PostIncubationReport::firstOrFail();
        $this->assertSame('draft', $report->status);
        $this->post(route('tenant.post-incubation.reports.submit', $period))->assertSessionHasNoErrors();
        $this->assertSame('submitted', $report->fresh()->status);
        $this->put(route('tenant.post-incubation.reports.save', $period), ['revenueAmount' => 1])
            ->assertSessionHasErrors('report');

        $this->actingAs($this->admin)->patch(route('admin.post-incubation.reports.review', $report), [
            'status' => 'revision_required',
            'reviewNotes' => 'Jelaskan pencapaian dengan lebih rinci.',
        ])->assertSessionHasNoErrors();
        $this->assertSame('revision_required', $report->fresh()->status);

        $this->actingAs($this->tenant->user)->put(route('tenant.post-incubation.reports.save', $period), [
            'revenueAmount' => 25000000,
            'productionQuantity' => 1200,
            'productionUnit' => 'unit',
            'soldQuantity' => 1050,
            'employeeCount' => 5,
            'achievements' => 'Menambah lima reseller aktif.',
        ])->assertSessionHasNoErrors();
        $this->post(route('tenant.post-incubation.reports.submit', $period))->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->patch(route('admin.post-incubation.reports.review', $report), [
            'status' => 'verified',
            'reviewNotes' => 'Data telah diperiksa.',
        ])->assertSessionHasNoErrors();
        $this->assertSame('verified', $report->fresh()->status);

        $secondPeriod = new PostIncubationPeriod;
        $secondPeriod->forceFill([
            'inkubis_program_id' => $this->program->id,
            'name' => 'Triwulan II 2027',
            'starts_on' => '2027-04-01',
            'ends_on' => '2027-06-30',
            'due_on' => '2027-07-10',
            'is_active' => true,
            'created_by' => $this->admin->id,
        ])->save();
        $second = new PostIncubationReport;
        $second->forceFill([
            'post_incubation_period_id' => $secondPeriod->id,
            'inkubis_tenant_id' => $this->tenant->id,
            'status' => 'verified',
            'revenue_amount' => 30000000,
            'production_quantity' => 1400,
            'production_unit' => 'unit',
            'sold_quantity' => 1250,
            'employee_count' => 6,
            'submitted_at' => now(),
            'reviewed_by' => $this->admin->id,
            'reviewed_at' => now(),
        ])->save();

        $this->actingAs($this->tenant->user)->get(route('tenant.post-incubation.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('chartSeries', 2)
                ->where('chartSeries.0.revenue', 25000000)
                ->where('chartSeries.1.revenue', 30000000));
        $this->actingAs($this->admin)->get(route('admin.post-incubation.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('totals.verified', 2)
                ->has('chartSeries', 1)
                ->has('chartSeries.0.values', 2));
    }

    public function test_admin_sets_effective_date_and_system_applies_tenant_phase_decision(): void
    {
        $this->travelTo(Carbon::parse('2027-01-10 09:00:00'));
        $incubationStage = new InkubisStage;
        $incubationStage->forceFill(['tahapan_inkubasi' => InkubisProgram::STAGE_INCUBATION])->save();
        $tenant = new InkubisTenant;
        $tenant->forceFill([
            'user_id' => User::factory()->create(['role' => 'tenant'])->id,
            'inkubis_program_id' => $this->program->id,
            'tahapan_inkubasi_id' => $incubationStage->id,
            'nama_tenant' => 'Usaha Masa Inkubasi',
            'jenis_produk' => 'Kimia',
            'deskripsi' => 'Tenant yang fasenya ditentukan admin.',
        ])->save();

        $this->actingAs($this->admin)->put(route('admin.post-incubation.transitions.schedule', $tenant), [
            'effectiveOn' => '2027-01-15',
            'notes' => 'Keputusan rapat tim pengelola.',
        ])->assertSessionHasNoErrors();

        $this->assertSame($incubationStage->id, $tenant->fresh()->tahapan_inkubasi_id);
        $this->assertDatabaseHas('tenant_stage_transitions', [
            'inkubis_tenant_id' => $tenant->id,
            'status' => 'scheduled',
            'effective_on' => '2027-01-15 00:00:00',
        ]);

        $this->actingAs($tenant->user)->get(route('tenant.post-incubation.index'))
            ->assertInertia(fn (Assert $page) => $page->where('isEligible', false));

        $this->actingAs($this->admin)->put(route('admin.post-incubation.transitions.schedule', $tenant), [
            'effectiveOn' => '2027-01-10',
            'notes' => 'Diberlakukan hari ini oleh admin.',
        ])->assertSessionHasNoErrors();

        $postStageId = InkubisStage::where('tahapan_inkubasi', InkubisProgram::STAGE_POST_INCUBATION)->value('id');
        $this->assertSame($postStageId, $tenant->fresh()->tahapan_inkubasi_id);
        $this->assertSame('applied', TenantStageTransition::latest('id')->firstOrFail()->status);

        $this->actingAs($tenant->user)->get(route('tenant.post-incubation.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('isEligible', true)
                ->where('currentStage', InkubisProgram::STAGE_POST_INCUBATION));
    }

    public function test_admin_can_cancel_a_future_phase_decision(): void
    {
        $incubationStage = new InkubisStage;
        $incubationStage->forceFill(['tahapan_inkubasi' => InkubisProgram::STAGE_INCUBATION])->save();
        $tenant = new InkubisTenant;
        $tenant->forceFill([
            'user_id' => User::factory()->create(['role' => 'tenant'])->id,
            'inkubis_program_id' => $this->program->id,
            'tahapan_inkubasi_id' => $incubationStage->id,
            'nama_tenant' => 'Tenant Jadwal Batal',
            'jenis_produk' => 'Olahan Karet',
            'deskripsi' => 'Tenant dengan jadwal yang dibatalkan.',
        ])->save();

        $this->actingAs($this->admin)->put(route('admin.post-incubation.transitions.schedule', $tenant), [
            'effectiveOn' => now()->addMonth()->toDateString(),
        ])->assertSessionHasNoErrors();
        $this->delete(route('admin.post-incubation.transitions.cancel', $tenant))->assertSessionHasNoErrors();

        $this->assertSame($incubationStage->id, $tenant->fresh()->tahapan_inkubasi_id);
        $this->assertSame('cancelled', TenantStageTransition::latest('id')->firstOrFail()->status);
    }
}
