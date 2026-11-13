<?php

namespace Tests\Feature;

use App\Models\FormPendaftaran;
use App\Models\InkubisProgram;
use App\Models\InkubisStage;
use App\Models\JadwalPendaftaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SelectionFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $staff;
    private User $applicant;
    private InkubisProgram $program;
    private FormPendaftaran $registration;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->staff = User::factory()->create(['role' => 'staff']);
        $this->applicant = User::factory()->create(['role' => 'user']);

        $stage = new InkubisStage;
        $stage->tahapan_inkubasi = 'Pra-Inkubasi';
        $stage->save();
        $this->program = new InkubisProgram;
        $this->program->forceFill([
            'tahapan_inkubasi_id' => $stage->id,
            'nama_program' => 'Seleksi Tenant 2026',
            'deskripsi' => 'Program uji seleksi',
            'tanggal_penyelenggaraan' => now(),
            'pra_kewirausahaan' => false,
        ])->save();
        $this->program->staffMembers()->attach($this->staff->id);

        $schedule = new JadwalPendaftaran;
        $schedule->forceFill([
            'inkubis_program_id' => $this->program->id,
            'tanggal_buka' => now()->subDay(),
            'tanggal_tutup' => now()->addDay(),
            'status' => 'buka',
        ])->save();

        $this->registration = new FormPendaftaran;
        $this->registration->forceFill([
            'user_id' => $this->applicant->id,
            'inkubis_program_id' => $this->program->id,
            'jadwal_pendaftaran_id' => $schedule->id,
            'nama_tenant' => 'Kopi Seleksi',
            'jenis_produk' => 'Makanan & Minuman',
            'deskripsi' => 'Usaha kopi lokal.',
            'email' => 'kopi@example.com',
            'no_hp' => '08123456789',
            'dokumen_pendukungan' => 'proposal.pdf',
        ])->save();
    }

    public function test_complete_assessment_is_calculated_and_allows_final_decision(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.selection.criteria.store', $this->program), [
                'name' => 'Kelayakan usaha', 'description' => 'Nilai model bisnis.', 'weight' => 60, 'sort_order' => 1, 'active' => true,
            ])->assertSessionHasNoErrors();
        $this->post(route('admin.selection.criteria.store', $this->program), [
            'name' => 'Kesiapan produk', 'description' => 'Nilai kesiapan produk.', 'weight' => 40, 'sort_order' => 2, 'active' => true,
        ])->assertSessionHasNoErrors();
        $criteria = $this->program->selectionCriteria()->get();

        $this->patch(route('admin.selection.assessors.update', [$this->program, $this->registration]), [
            'assessor_ids' => [$this->staff->id],
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->staff)->put(route('staff.selection.submit', [$this->program, $this->registration]), [
            'notes' => 'Layak melanjutkan seleksi.',
            'scores' => [
                ['criterion_id' => $criteria[0]->id, 'score' => 80, 'notes' => 'Model cukup kuat.'],
                ['criterion_id' => $criteria[1]->id, 'score' => 90, 'notes' => 'Produk siap.'],
            ],
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->get(route('admin.selection.index', $this->program))
            ->assertInertia(fn (Assert $page) => $page
                ->where('registrations.0.selection.final_score', 84)
                ->where('registrations.0.selection.complete', true)
                ->where('registrations.0.selection.submitted_count', 1));

        $this->patch(route('admin.registration.decide', $this->registration), ['status' => 'accepted'])
            ->assertSessionHasNoErrors();
        $this->assertSame('accepted', $this->registration->fresh()->status);
        $this->assertSame('tenant', $this->applicant->fresh()->role);
    }

    public function test_decision_is_blocked_until_every_assigned_assessor_submits(): void
    {
        $criterion = $this->program->selectionCriteria()->create([
            'name' => 'Proposal', 'weight' => 100, 'sort_order' => 1, 'active' => true,
        ]);
        $secondStaff = User::factory()->create(['role' => 'staff']);
        $this->program->staffMembers()->attach($secondStaff->id);

        $this->actingAs($this->admin)->patch(route('admin.selection.assessors.update', [$this->program, $this->registration]), [
            'assessor_ids' => [$this->staff->id, $secondStaff->id],
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->staff)->put(route('staff.selection.submit', [$this->program, $this->registration]), [
            'scores' => [['criterion_id' => $criterion->id, 'score' => 75, 'notes' => null]],
            'notes' => null,
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->patch(route('admin.registration.decide', $this->registration), ['status' => 'accepted'])
            ->assertSessionHasErrors('decision');
        $this->assertSame('pending', $this->registration->fresh()->status);
        $this->assertSame('user', $this->applicant->fresh()->role);
    }

    public function test_unassigned_staff_cannot_open_or_submit_an_assessment(): void
    {
        $criterion = $this->program->selectionCriteria()->create([
            'name' => 'Proposal', 'weight' => 100, 'sort_order' => 1, 'active' => true,
        ]);
        $otherStaff = User::factory()->create(['role' => 'staff']);
        $this->program->staffMembers()->attach($otherStaff->id);

        $this->actingAs($otherStaff)
            ->get(route('staff.selection.edit', [$this->program, $this->registration]))
            ->assertForbidden();
        $this->put(route('staff.selection.submit', [$this->program, $this->registration]), [
            'scores' => [['criterion_id' => $criterion->id, 'score' => 100]],
        ])->assertForbidden();
        $this->assertDatabaseCount('inkubis_registration_assessments', 0);
    }
}
