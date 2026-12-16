<?php

namespace Tests\Feature;

use App\Models\FormPendaftaran;
use App\Models\InkubisProgram;
use App\Models\InkubisStage;
use App\Models\JadwalPendaftaran;
use App\Models\User;
use App\Support\ProgramStageSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SelectionFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;
    private User $applicant;
    private InkubisProgram $program;
    private FormPendaftaran $registration;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('google');
        $this->superAdmin = User::factory()->create(['role' => 'super_admin']);
        $this->applicant = User::factory()->create(['role' => 'user']);

        $preEntrepreneurshipStage = new InkubisStage;
        $preEntrepreneurshipStage->tahapan_inkubasi = 'Pra-Kewirausahaan';
        $preEntrepreneurshipStage->save();
        $stage = new InkubisStage;
        $stage->tahapan_inkubasi = 'Pra-Inkubasi';
        $stage->save();
        $incubationStage = new InkubisStage;
        $incubationStage->tahapan_inkubasi = 'Masa-Inkubasi';
        $incubationStage->save();
        $postIncubationStage = new InkubisStage;
        $postIncubationStage->tahapan_inkubasi = 'Pasca-Inkubasi';
        $postIncubationStage->save();
        $this->program = new InkubisProgram;
        $this->program->forceFill([
            'tahapan_inkubasi_id' => $stage->id,
            'nama_program' => 'Seleksi Tenant 2026',
            'deskripsi' => 'Program uji seleksi',
            'tanggal_penyelenggaraan' => now(),
            'pra_kewirausahaan' => false,
        ])->save();
        $schedule = new JadwalPendaftaran;
        $schedule->forceFill([
            'inkubis_program_id' => $this->program->id,
            'tanggal_buka' => now()->subDays(2),
            'tanggal_tutup' => now()->subDay(),
            'status' => 'tutup',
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
            'dokumen_original_name' => 'proposal.pdf',
            'status' => 'in_review',
            'current_stage' => 'documents',
            'submitted_at' => now(),
        ])->save();
        foreach (['documents', 'interview', 'field_validation'] as $stageName) {
            $this->registration->stages()->create([
                'stage' => $stageName,
                'status' => $stageName === 'documents' ? 'in_progress' : 'pending',
            ]);
        }
    }

    public function test_three_completed_stages_allow_final_tenant_appointment(): void
    {
        $this->actingAs($this->superAdmin)->patch(route('admin.registrations.documents.review', $this->registration), [
            'status' => 'passed', 'public_notes' => null,
        ])->assertSessionHasNoErrors();
        $this->assertSame('interview', $this->registration->fresh()->current_stage);
        $this->assertSame('user', $this->applicant->fresh()->role);

        $this->patch(route('admin.registrations.interview.schedule', $this->registration), [
            'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'), 'location' => 'BDI Medan',
        ])->assertSessionHasNoErrors();
        $this->patch(route('admin.registrations.interview.decision', $this->registration), [
            'status' => 'passed', 'public_notes' => 'Wawancara memenuhi kriteria.',
        ])->assertSessionHasNoErrors();

        $this->patch(route('admin.registrations.field.decision', $this->registration), [
            'status' => 'passed', 'public_notes' => 'Usaha tervalidasi.',
        ])->assertSessionHasNoErrors();

        $this->assertSame('awaiting_final', $this->registration->fresh()->status);
        $this->assertSame('user', $this->applicant->fresh()->role);
        $this->patch(route('admin.registrations.finalize', $this->registration), ['status' => 'accepted'])
            ->assertSessionHasNoErrors();
        $this->assertSame('accepted', $this->registration->fresh()->status);
        $this->assertSame('tenant', $this->applicant->fresh()->role);
        $this->assertSame('Masa-Inkubasi', $this->program->fresh()->stage->tahapan_inkubasi);
        $this->assertDatabaseHas('inkubis_tenants', [
            'user_id' => $this->applicant->id,
            'inkubis_program_id' => $this->program->id,
            'source_registration_id' => $this->registration->id,
        ]);
        $this->assertSame('Masa-Inkubasi', $this->applicant->fresh()->tenant->stage->tahapan_inkubasi);
        $this->actingAs($this->applicant->fresh())->get(route('tenant.dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tenant/Dashboard')
                ->where('selectionSnapshot.businessName', 'Kopi Seleksi')
                ->where('selectionSnapshot.description', 'Usaha kopi lokal.')
                ->where('auth.learningStageSlug', 'inkubasi'));
        $this->patch(route('tenant.profile.update'), ['description' => 'Kondisi usaha terkini setelah diterima.'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Kondisi usaha terkini setelah diterima.', $this->applicant->fresh()->tenant->deskripsi);
        $this->assertSame('Usaha kopi lokal.', $this->registration->fresh()->deskripsi);
        $postIncubationStageId = InkubisStage::where('tahapan_inkubasi', 'Pasca-Inkubasi')->value('id');
        $this->program->forceFill(['tahapan_inkubasi_id' => $postIncubationStageId])->save();
        $this->applicant->fresh()->tenant->forceFill(['tahapan_inkubasi_id' => $postIncubationStageId])->save();
        $this->actingAs($this->applicant->fresh())->get(route('tenant.dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.learningStageSlug', 'pasca-inkubasi'));
        $this->actingAs($this->applicant->fresh())->get(route('applications.show', $this->registration))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Applications/Show')
                ->where('registration.status', 'accepted')
                ->where('registration.user_id', $this->applicant->id));
    }

    public function test_accepted_participant_enters_incubation_before_program_selection_is_complete(): void
    {
        $otherApplicant = User::factory()->create(['role' => 'user']);
        $otherRegistration = new FormPendaftaran;
        $otherRegistration->forceFill([
            'user_id' => $otherApplicant->id,
            'inkubis_program_id' => $this->program->id,
            'jadwal_pendaftaran_id' => $this->registration->jadwal_pendaftaran_id,
            'nama_tenant' => 'Usaha Lain',
            'jenis_produk' => 'Makanan & Minuman',
            'deskripsi' => 'Masih diseleksi.',
            'email' => 'lain@example.com',
            'no_hp' => '081200000001',
            'dokumen_pendukungan' => 'lain.pdf',
            'status' => 'in_review',
            'current_stage' => 'documents',
            'submitted_at' => now(),
        ])->save();

        $this->actingAs($this->superAdmin)->patch(route('admin.registrations.documents.review', $this->registration), [
            'status' => 'passed', 'public_notes' => null,
        ])->assertSessionHasNoErrors();
        $this->patch(route('admin.registrations.interview.schedule', $this->registration), [
            'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'), 'location' => 'BDI Medan',
        ])->assertSessionHasNoErrors();
        $this->patch(route('admin.registrations.interview.decision', $this->registration), [
            'status' => 'passed', 'public_notes' => 'Lulus wawancara.',
        ])->assertSessionHasNoErrors();
        $this->patch(route('admin.registrations.field.decision', $this->registration), [
            'status' => 'passed', 'public_notes' => 'Lulus validasi.',
        ])->assertSessionHasNoErrors();
        $this->patch(route('admin.registrations.finalize', $this->registration), ['status' => 'accepted'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Pra-Inkubasi', $this->program->fresh()->stage->tahapan_inkubasi);
        $this->assertSame('Masa-Inkubasi', $this->applicant->fresh()->tenant->stage->tahapan_inkubasi);

        $otherRegistration->forceFill(['status' => 'rejected', 'current_stage' => 'completed'])->save();
        ProgramStageSynchronizer::synchronize();

        $this->assertSame('Masa-Inkubasi', $this->program->fresh()->stage->tahapan_inkubasi);
    }

    public function test_final_decision_is_blocked_until_every_stage_passes(): void
    {
        $this->actingAs($this->superAdmin)->patch(route('admin.registrations.finalize', $this->registration), ['status' => 'accepted'])
            ->assertSessionHasErrors('decision');
        $this->assertSame('in_review', $this->registration->fresh()->status);
        $this->assertSame('user', $this->applicant->fresh()->role);
    }

    public function test_document_notes_are_only_required_and_saved_for_revision_or_rejection(): void
    {
        $this->actingAs($this->superAdmin)->patch(route('admin.registrations.documents.review', $this->registration), [
            'status' => 'revision_required',
        ])->assertSessionHasErrors('public_notes');

        $this->patch(route('admin.registrations.documents.review', $this->registration), [
            'status' => 'passed',
            'public_notes' => 'Catatan lama yang tidak boleh tersimpan.',
        ])->assertSessionHasNoErrors();

        $documentStage = $this->registration->stages()->where('stage', 'documents')->firstOrFail();
        $this->assertNull($documentStage->public_notes);
    }

    public function test_only_owner_sees_tracking_and_only_super_admin_manages_stages(): void
    {
        $this->actingAs($this->applicant)->get(route('applications.show', $this->registration))
            ->assertInertia(fn (Assert $page) => $page->component('Applications/Show')->where('registration.id', $this->registration->id));
        $this->patch(route('admin.registrations.documents.review', $this->registration), [
            'status' => 'passed',
        ])->assertForbidden();

        $otherUser = User::factory()->create(['role' => 'user']);
        $this->actingAs($otherUser)->get(route('applications.show', $this->registration))->assertForbidden();
    }

    public function test_user_can_resubmit_documents_only_after_revision_request(): void
    {
        $this->actingAs($this->applicant)->post(route('applications.documents.resubmit', $this->registration), [
            'dokumen' => UploadedFile::fake()->create('terlalu-cepat.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('dokumen');

        $this->actingAs($this->superAdmin)->patch(route('admin.registrations.documents.review', $this->registration), [
            'status' => 'revision_required',
            'public_notes' => 'Lengkapi proposal dan legalitas usaha.',
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->applicant)->post(route('applications.documents.resubmit', $this->registration), [
            'dokumen' => UploadedFile::fake()->create('proposal-revisi.pdf', 10, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $stage = $this->registration->stages()->where('stage', 'documents')->firstOrFail();
        $this->assertSame('in_progress', $stage->status);
        $this->assertNotSame('proposal.pdf', $this->registration->fresh()->dokumen_pendukungan);
        $this->assertSame('proposal-revisi.pdf', $this->registration->fresh()->dokumen_original_name);
        $this->assertDatabaseHas('inkubis_registration_histories', [
            'form_pendaftaran_id' => $this->registration->id,
            'event' => 'documents_resubmitted',
        ]);
    }
}
