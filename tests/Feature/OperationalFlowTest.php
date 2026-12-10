<?php

namespace Tests\Feature;

use App\Models\FormPendaftaran;
use App\Models\InkubisDocument;
use App\Models\InkubisMentoringNote;
use App\Models\InkubisProgram;
use App\Models\InkubisStage;
use App\Models\InkubisTenant;
use App\Models\JadwalPendaftaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Tests\TestCase;

class OperationalFlowTest extends TestCase
{
    use RefreshDatabase;

    private InkubisProgram $program;

    private InkubisStage $stage;

    private JadwalPendaftaran $schedule;

    private User $admin;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('google');
        Storage::fake('local');
        $this->admin = User::factory()->create(['role' => 'super_admin']);
        $this->staff = $this->admin;
        $this->stage = new InkubisStage;
        $this->stage->tahapan_inkubasi = 'Pra-Kewirausahaan';
        $this->stage->save();
        $this->program = new InkubisProgram;
        $this->program->forceFill(['tahapan_inkubasi_id' => $this->stage->id, 'nama_program' => 'Program Uji', 'deskripsi' => 'Program', 'tanggal_penyelenggaraan' => now(), 'pra_kewirausahaan' => true])->save();
        $this->schedule = new JadwalPendaftaran;
        $this->schedule->forceFill(['inkubis_program_id' => $this->program->id, 'tanggal_buka' => now()->subDay(), 'tanggal_tutup' => now()->addDay(), 'status' => 'buka'])->save();
    }

    private function payload(): array
    {
        return ['namaTenant' => 'Usaha Peserta', 'jenisProduk' => 'Makanan & Minuman', 'deskripsi' => 'Deskripsi usaha', 'email' => 'bisnis@example.com', 'noHp' => '08123456789', 'dokumen' => UploadedFile::fake()->create('proposal.pdf', 10, 'application/pdf')];
    }

    private function registration(?User $user = null): FormPendaftaran
    {
        $user ??= User::factory()->create();
        $form = new FormPendaftaran;
        $form->forceFill(['user_id' => $user->id, 'inkubis_program_id' => $this->program->id, 'jadwal_pendaftaran_id' => $this->schedule->id, 'nama_tenant' => 'Usaha Peserta', 'jenis_produk' => 'Makanan & Minuman', 'deskripsi' => 'Deskripsi usaha', 'email' => 'bisnis@example.com', 'no_hp' => '08123456789', 'dokumen_pendukungan' => 'proposal.pdf'])->save();
        Storage::disk('google')->put('proposal.pdf', 'proposal');

        return $form;
    }

    private function tenant(?InkubisProgram $program = null): InkubisTenant
    {
        $tenant = new InkubisTenant;
        $tenant->forceFill(['user_id' => User::factory()->create(['role' => 'tenant'])->id, 'inkubis_program_id' => ($program ?? $this->program)->id, 'nama_tenant' => 'Usaha Tenant', 'jenis_produk' => 'Makanan & Minuman', 'deskripsi' => 'Deskripsi'])->save();

        return $tenant;
    }

    private function document(InkubisTenant $tenant, string $visibility = 'Tenant'): InkubisDocument
    {
        $doc = new InkubisDocument;
        $doc->forceFill(['user_id' => $tenant->user_id, 'inkubis_program_id' => $tenant->inkubis_program_id, 'tahapan_inkubasi_id' => $this->stage->id, 'title' => 'Laporan', 'path_dokumen' => 'doc-'.$tenant->id.'.pdf', 'visibility' => $visibility, 'file_size' => 10, 'mime_type' => 'application/pdf'])->save();
        $doc->accessibleTenants()->attach($tenant->id);
        Storage::disk('google')->put($doc->path_dokumen, 'isi dokumen');

        return $doc;
    }

    private function image(string $name = 'logo.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aX1sAAAAASUVORK5CYII='));
    }

    public function legacy_registration_to_admission_is_one_complete_flow(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/form-pendaftaran/'.$this->schedule->id, $this->payload())->assertSessionHasNoErrors();
        $form = FormPendaftaran::firstOrFail();
        $this->assertSame($this->schedule->id, $form->jadwal_pendaftaran_id);
        $this->get('/')->assertInertia(fn (Assert $p) => $p->has('myRegistrations', 1)->where('myRegistrations.0.status', 'pending'));
        $this->actingAs($this->admin)->patch('/registrations/'.$form->id.'/decision', ['status' => 'accepted'])->assertSessionHasNoErrors();
        $this->assertSame('accepted', $form->fresh()->status);
        $this->assertSame('tenant', $user->fresh()->role);
        $this->assertSame($this->program->id, $user->fresh()->tenant->inkubis_program_id);
        $this->assertSame('Usaha Peserta', $user->fresh()->tenant->nama_tenant);
        $this->assertSame('Usaha Peserta', $user->fresh()->tenant->brand_name);
        $this->assertSame('08123456789', $user->fresh()->tenant->phone);
        $this->actingAs($user->fresh())->get('/tenant-dashboard')->assertOk();
    }

    public function test_repeated_registration_does_not_upload_twice(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/form-pendaftaran/'.$this->schedule->id, $this->payload())->assertSessionHasNoErrors();
        $this->post('/form-pendaftaran/'.$this->schedule->id, $this->payload())->assertSessionHasErrors('pendaftaran');
        $this->assertDatabaseCount('form_pendaftarans', 1);
        $this->assertCount(1, Storage::disk('google')->allFiles());
    }

    public function test_database_enforces_one_registration_per_user_schedule(): void
    {
        $form = $this->registration();
        $copy = $form->replicate();
        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        $copy->save();
    }

    public function legacy_rejection_requires_reason_and_is_visible_only_to_owner(): void
    {
        $form = $this->registration();
        $this->actingAs($this->admin)->patch('/registrations/'.$form->id.'/decision', ['status' => 'rejected'])->assertSessionHasErrors('rejection_reason');
        $this->patch('/registrations/'.$form->id.'/decision', ['status' => 'rejected', 'rejection_reason' => 'Dokumen belum lengkap.'])->assertSessionHasNoErrors();
        $this->assertSame('user', $form->user->fresh()->role);
        $this->actingAs($form->user)->get('/')->assertInertia(fn (Assert $p) => $p->where('myRegistrations.0.rejection_reason', 'Dokumen belum lengkap.'));
        $this->actingAs(User::factory()->create())->get('/')->assertInertia(fn (Assert $p) => $p->has('myRegistrations', 0));
    }

    public function legacy_repeat_decision_and_non_admin_decision_are_rejected(): void
    {
        $form = $this->registration();
        $this->actingAs($form->user)->patch('/registrations/'.$form->id.'/decision', ['status' => 'accepted'])->assertForbidden();
        $this->actingAs($this->admin)->patch('/registrations/'.$form->id.'/decision', ['status' => 'accepted'])->assertSessionHasNoErrors();
        $this->patch('/registrations/'.$form->id.'/decision', ['status' => 'rejected', 'rejection_reason' => 'Ubah'])->assertSessionHasErrors('decision');
        $this->assertDatabaseCount('inkubis_tenants', 1);
        $this->assertSame('accepted', $form->fresh()->status);
    }

    public function legacy_admission_never_overwrites_protected_roles_or_existing_tenant(): void
    {
        foreach (['admin', 'super_admin', 'staff'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $form = $this->registration($user);
            $this->actingAs($this->admin)->patch('/registrations/'.$form->id.'/decision', ['status' => 'accepted'])->assertSessionHasErrors('decision');
            $this->assertSame($role, $user->fresh()->role);
        }
        $tenant = $this->tenant();
        $form = $this->registration($tenant->user);
        $this->patch('/registrations/'.$form->id.'/decision', ['status' => 'accepted'])->assertSessionHasErrors('decision');
        $this->assertSame('pending', $form->fresh()->status);
        $this->assertSame($this->program->id, $tenant->fresh()->inkubis_program_id);
    }

    public function legacy_admission_failure_rolls_back_tenant_and_role(): void
    {
        $form = $this->registration();
        FormPendaftaran::updating(fn () => throw new \RuntimeException('Simpan gagal'));
        try {
            $this->actingAs($this->admin)->patch('/registrations/'.$form->id.'/decision', ['status' => 'accepted'])->assertSessionHasErrors('decision');
            $this->assertDatabaseCount('inkubis_tenants', 0);
            $this->assertSame('user', $form->user->fresh()->role);
            $this->assertSame('pending', $form->fresh()->status);
        } finally {
            FormPendaftaran::flushEventListeners();
        }
    }

    public function test_registration_file_checks_ownership_and_handles_drive_failure(): void
    {
        $form = $this->registration();
        $this->actingAs(User::factory()->create())->get('/registrations/'.$form->id.'/file')->assertForbidden();
        $this->actingAs($form->user)->get('/registrations/'.$form->id.'/file')->assertOk()->assertContent('proposal');
        Storage::disk('google')->delete('proposal.pdf');
        $this->getJson('/registrations/'.$form->id.'/file')->assertStatus(503)->assertJsonStructure(['message']);
    }

    public function test_tenant_upload_staff_validation_download_and_delete_rules(): void
    {
        $tenant = $this->tenant();
        $this->actingAs($tenant->user)->post('/documents', ['title' => 'Laporan', 'program_id' => $this->program->id, 'stage_id' => $this->stage->id, 'visibility' => 'Tenant', 'file' => UploadedFile::fake()->create('laporan.pdf', 10, 'application/pdf')])->assertSessionHasNoErrors();
        $doc = InkubisDocument::firstOrFail();
        $this->assertTrue($doc->accessibleTenants()->whereKey($tenant->id)->exists());
        $this->get('/documents/'.$doc->id.'/file')->assertOk();
        $this->get('/documents/'.$doc->id.'/file?preview=1')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->patch('/documents/'.$doc->id.'/validate')->assertForbidden();
        $this->actingAs($this->staff)->patch('/documents/'.$doc->id.'/validate')->assertSessionHasNoErrors();
        $this->assertNotNull($doc->fresh()->validated_at);
        $this->actingAs($tenant->user)->delete('/documents/'.$doc->id)->assertForbidden();
        Storage::disk('google')->assertExists($doc->path_dokumen);
    }

    public function test_document_access_is_consistent_across_list_file_and_delete(): void
    {
        $owner = $this->tenant();
        $other = $this->tenant();
        $doc = $this->document($owner);
        $this->actingAs($other->user)->get('/tenant-dashboard')->assertInertia(fn (Assert $p) => $p->has('documents', 0));
        $this->get('/documents/'.$doc->id.'/file')->assertForbidden();
        $this->get('/documents/'.$doc->id.'/file?preview=1')->assertForbidden();
        $this->delete('/documents/'.$doc->id)->assertForbidden();
        $doc->accessibleTenants()->attach($other->id);
        $this->get('/tenant-dashboard')->assertInertia(fn (Assert $p) => $p->has('documents', 1));
        $this->get('/documents/'.$doc->id.'/file')->assertOk();
        $this->delete('/documents/'.$doc->id)->assertForbidden();
    }

    public function test_public_document_stays_inside_its_program_and_internal_stays_private(): void
    {
        $owner = $this->tenant();
        $sameProgram = $this->tenant();
        $otherProgram = $this->program->replicate();
        $otherProgram->nama_program = 'Lain';
        $otherProgram->save();
        $outside = $this->tenant($otherProgram);
        $doc = $this->document($owner, 'Public');
        $this->actingAs($sameProgram->user)->get('/documents/'.$doc->id.'/file')->assertOk();
        $this->actingAs($outside->user)->get('/documents/'.$doc->id.'/file')->assertForbidden();
        $doc->visibility = 'Inkubis_Tim';
        $doc->save();
        $this->actingAs($owner->user)->get('/documents/'.$doc->id.'/file')->assertForbidden();
        $this->actingAs($this->staff)->get('/documents/'.$doc->id.'/file')->assertOk();
    }

    public function test_manager_cannot_share_document_with_tenant_from_another_program(): void
    {
        $otherProgram = $this->program->replicate();
        $otherProgram->nama_program = 'Lain';
        $otherProgram->save();
        $outside = $this->tenant($otherProgram);
        $this->actingAs($this->staff)->post('/documents', ['title' => 'Materi', 'program_id' => $this->program->id, 'stage_id' => $this->stage->id, 'visibility' => 'Tenant', 'tenant_ids' => [$outside->id], 'file' => UploadedFile::fake()->create('materi.pdf', 10, 'application/pdf')])->assertSessionHasErrors('tenant_ids.0');
        $this->assertDatabaseCount('inkubis_documents', 0);
    }

    public function test_document_deletion_updates_database_and_storage(): void
    {
        $tenant = $this->tenant();
        $doc = $this->document($tenant);
        $this->actingAs($tenant->user)->delete('/documents/'.$doc->id)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('inkubis_documents', ['id' => $doc->id]);
        Storage::disk('google')->assertMissing($doc->path_dokumen);
    }

    public function test_failed_document_upload_or_delete_keeps_database_consistent(): void
    {
        $tenant = $this->tenant();
        $doc = $this->document($tenant);
        $disk = Mockery::mock();
        $disk->shouldReceive('get')->andReturn('isi');
        $disk->shouldReceive('delete')->andReturn(false);
        $disk->shouldReceive('directoryExists')->once()->andReturn(false);
        $disk->shouldReceive('makeDirectory')->once()->andReturn(true);
        $disk->shouldReceive('put')->andReturn(false);
        Storage::shouldReceive('disk')->with('google')->andReturn($disk);
        $this->actingAs($tenant->user)->delete('/documents/'.$doc->id)->assertSessionHasErrors('storage');
        $this->assertDatabaseHas('inkubis_documents', ['id' => $doc->id]);
        $this->post('/documents', ['title' => 'Laporan', 'program_id' => $this->program->id, 'stage_id' => $this->stage->id, 'visibility' => 'Tenant', 'file' => UploadedFile::fake()->create('laporan.pdf', 10, 'application/pdf')])->assertSessionHasErrors('storage');
        $this->assertDatabaseCount('inkubis_documents', 1);
    }

    public function legacy_staff_phase_and_tenant_are_scoped_to_program(): void
    {
        $tenant = $this->tenant();
        $this->document($tenant);
        $otherProgram = $this->program->replicate();
        $otherProgram->nama_program = 'Lain';
        $otherProgram->save();
        $otherTenant = $this->tenant($otherProgram);
        $this->actingAs($this->staff)->get('/staff/program/'.$otherProgram->id.'/stage/'.$this->stage->id)->assertForbidden();
        $this->get('/staff/program/'.$otherProgram->id.'/tenant/'.$tenant->id)->assertNotFound();
        $this->get('/staff/program/'.$otherProgram->id.'/tenant/'.$otherTenant->id)->assertForbidden();
        $this->patch('/staff/program/'.$otherProgram->id.'/tenant/'.$otherTenant->id, [
            'nama_tenant' => 'Tidak Boleh Diubah',
            'jenis_produk' => 'Makanan & Minuman',
        ])->assertForbidden();
        $this->assertNotSame('Tidak Boleh Diubah', $otherTenant->fresh()->nama_tenant);
        $this->get('/staff/program/'.$this->program->id.'/stage/'.$this->stage->id)->assertInertia(fn (Assert $p) => $p->has('documents', 1));
    }

    public function legacy_admin_assigns_staff_and_staff_only_sees_assigned_programs(): void
    {
        $otherStaff = User::factory()->create(['role' => 'staff']);
        $otherProgram = $this->program->replicate();
        $otherProgram->nama_program = 'Program Lain';
        $otherProgram->save();

        $this->actingAs($this->admin)->patch('/kelola-program/'.$otherProgram->id.'/staff', [
            'staff_ids' => [$otherStaff->id],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('inkubis_program_staff', [
            'inkubis_program_id' => $otherProgram->id,
            'user_id' => $otherStaff->id,
        ]);
        $this->actingAs($otherStaff)->get('/staff-dashboard')->assertInertia(fn (Assert $page) => $page
            ->component('Staff/Dashboard')
            ->has('programs', 1)
            ->where('programs.0.id', $otherProgram->id));
        $this->get('/staff/program/'.$this->program->id)->assertForbidden();

        $nonStaff = User::factory()->create(['role' => 'user']);
        $this->actingAs($this->admin)->patch('/kelola-program/'.$otherProgram->id.'/staff', [
            'staff_ids' => [$nonStaff->id],
        ])->assertSessionHasErrors('staff_ids.0');
        $this->actingAs($nonStaff)->patch('/kelola-program/'.$otherProgram->id.'/staff', [
            'staff_ids' => [],
        ])->assertForbidden();
    }

    public function legacy_staff_can_manage_own_mentoring_notes_for_assigned_tenant(): void
    {
        $tenant = $this->tenant();
        $payload = [
            'activity_date' => now()->toDateString(),
            'topic' => 'Evaluasi kemasan',
            'notes' => 'Tenant perlu memperjelas informasi komposisi dan masa simpan.',
            'follow_up_date' => now()->addWeek()->toDateString(),
            'status' => 'planned',
        ];

        $this->actingAs($this->staff)->post('/staff/program/'.$this->program->id.'/tenant/'.$tenant->id.'/mentoring-notes', $payload)
            ->assertSessionHasNoErrors();
        $note = InkubisMentoringNote::firstOrFail();
        $this->assertSame($this->staff->id, $note->staff_id);
        $this->get('/staff/program/'.$this->program->id.'/tenant/'.$tenant->id)
            ->assertInertia(fn (Assert $page) => $page->has('mentoringNotes', 1)->where('mentoringNotes.0.topic', 'Evaluasi kemasan'));

        $this->patch('/staff/program/'.$this->program->id.'/tenant/'.$tenant->id.'/mentoring-notes/'.$note->id, [
            ...$payload,
            'topic' => 'Evaluasi kemasan lanjutan',
            'status' => 'completed',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Evaluasi kemasan lanjutan', $note->fresh()->topic);

        $otherStaff = User::factory()->create(['role' => 'staff']);
        $this->program->staffMembers()->attach($otherStaff->id);
        $this->actingAs($otherStaff)->patch('/staff/program/'.$this->program->id.'/tenant/'.$tenant->id.'/mentoring-notes/'.$note->id, $payload)
            ->assertForbidden();
        $this->delete('/staff/program/'.$this->program->id.'/tenant/'.$tenant->id.'/mentoring-notes/'.$note->id)
            ->assertForbidden();

        $this->actingAs($this->staff)->delete('/staff/program/'.$this->program->id.'/tenant/'.$tenant->id.'/mentoring-notes/'.$note->id)
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('inkubis_mentoring_notes', ['id' => $note->id]);
    }

    public function legacy_unassigned_staff_cannot_create_mentoring_note_and_dashboard_has_operational_totals(): void
    {
        $tenant = $this->tenant();
        $this->document($tenant);
        InkubisMentoringNote::create([
            'inkubis_program_id' => $this->program->id,
            'inkubis_tenant_id' => $tenant->id,
            'staff_id' => $this->staff->id,
            'activity_date' => now()->toDateString(),
            'topic' => 'Pembahasan awal',
            'notes' => 'Pemetaan kebutuhan tenant.',
            'status' => 'completed',
        ]);

        $this->actingAs($this->staff)->get('/staff-dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('totals.programs', 1)
            ->where('totals.tenants', 1)
            ->where('totals.pendingDocuments', 1)
            ->where('totals.mentoringThisMonth', 1)
            ->has('pendingDocuments', 1)
            ->has('tenantProgress', 1));

        $unassigned = User::factory()->create(['role' => 'staff']);
        $this->actingAs($unassigned)->post('/staff/program/'.$this->program->id.'/tenant/'.$tenant->id.'/mentoring-notes', [
            'activity_date' => now()->toDateString(),
            'topic' => 'Tidak diizinkan',
            'notes' => 'Tidak boleh tersimpan.',
            'status' => 'completed',
        ])->assertForbidden();
        $this->assertDatabaseCount('inkubis_mentoring_notes', 1);
    }

    public function test_profile_media_and_contact_persist_and_are_private(): void
    {
        $tenant = $this->tenant();
        $this->actingAs($tenant->user)->patch('/tenant-profile', ['description' => 'Deskripsi baru', 'phone' => '081111111', 'email' => 'usaha@example.com', 'address' => 'Alamat usaha', 'socialMedia' => [['type' => 'instagram', 'value' => '@usaha']], 'logo' => $this->image()])->assertSessionHasNoErrors();
        $this->get('/tenant-profile')->assertInertia(fn (Assert $p) => $p->where('tenantProfile.phone', '081111111')->where('tenantProfile.address', 'Alamat usaha')->where('tenantProfile.socialMedia.0.value', '@usaha'));
        $this->get('/tenant-media/'.$tenant->id.'/logo')->assertOk();
        $other = $this->tenant();
        $this->actingAs($other->user)->get('/tenant-media/'.$tenant->id.'/logo')->assertForbidden();
    }

    public function test_extended_business_profile_persists_and_updates_completeness(): void
    {
        $tenant = $this->tenant();
        $payload = [
            'description' => 'Produk pangan praktis berbahan lokal.',
            'brandName' => 'Dapur Uji',
            'businessStartedYear' => 2022,
            'phone' => '081234567890',
            'email' => 'halo@dapuruji.id',
            'address' => 'Jalan Industri Nomor 1',
            'city' => 'Medan',
            'cityCode' => '1271',
            'province' => 'Sumatera Utara',
            'provinceCode' => '12',
            'district' => 'Medan Amplas',
            'districtCode' => '127109',
            'postalCode' => '20221',
            'legalForm' => 'Perorangan',
            'legalStatus' => 'terbit',
            'nib' => '1234567890123',
            'taxId' => '12.345.678.9-012.000',
            'certifications' => ['halal', 'spp_irt'],
            'productName' => 'Keripik Uji',
            'productMarketStatus' => 'dipasarkan',
            'productionCapacityValue' => 500,
            'productionCapacityUnit' => 'bungkus/bulan',
            'technologyUsed' => 'Mesin peniris minyak.',
            'competitiveAdvantage' => 'Bahan lokal dan tanpa pengawet.',
            'targetMarket' => 'Keluarga muda di Sumatera Utara.',
            'marketingChannels' => ['marketplace', 'reseller'],
            'monthlyRevenueRange' => '5_25',
            'employeeCount' => 4,
            'businessGoals' => 'Menambah dua puluh reseller aktif.',
            'incubationNeeds' => ['pemasaran', 'keuangan'],
            'socialMedia' => [['type' => 'instagram', 'value' => '@dapuruji']],
            'logo' => $this->image(),
        ];

        $this->actingAs($tenant->user)->patch('/tenant-profile', $payload)->assertSessionHasNoErrors();

        $tenant->refresh();
        $this->assertSame('Dapur Uji', $tenant->brand_name);
        $this->assertSame('1234567890123', $tenant->nib);
        $this->assertSame(['marketplace', 'reseller'], $tenant->marketing_channels);
        $this->assertSame(['pemasaran', 'keuangan'], $tenant->incubation_needs);
        $this->get('/tenant-dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('tenantProfile.brandName', 'Dapur Uji')
            ->where('profileCompleteness.score', 96)
            ->where('profileCompleteness.complete', false)
            ->where('profileCompleteness.sections.5.missing.0', 'Foto produk')
            ->where('learningOverview.materialCount', 0)
            ->where('learningOverview.activeTestCount', 0)
            ->where('learningOverview.inactiveTestCount', 0)
            ->has('profileOptions.businessClusters', 4));
    }

    public function test_nib_is_required_only_when_legal_status_is_issued(): void
    {
        $tenant = $this->tenant();

        $this->actingAs($tenant->user)->patch('/tenant-profile', [
            'description' => 'Usaha',
            'legalStatus' => 'terbit',
        ])->assertSessionHasErrors('nib');

        $this->patch('/tenant-profile', [
            'description' => 'Usaha',
            'legalStatus' => 'proses',
        ])->assertSessionHasNoErrors();

        $this->assertSame('proses', $tenant->fresh()->legal_status);
    }

    public function test_tenant_can_load_cascading_region_options(): void
    {
        $tenant = $this->tenant();
        foreach (['regions:provinces:all', 'regions:regencies:12', 'regions:districts:1271', 'regions:postal-codes:127109'] as $key) {
            Cache::forget($key);
        }
        Http::fake([
            '*/regions/provinces*' => Http::response([
                'data' => [['kode_prov' => '12', 'nama_provinsi' => 'Sumatera Utara']],
                'meta' => ['source' => 'Data uji'],
            ]),
            '*/regions/regencies*' => Http::response([
                'data' => [['kode_kab' => '1271', 'nama_kabupaten' => 'Kota Medan']],
                'meta' => ['source' => 'Data uji'],
            ]),
            '*/regions/districts*' => Http::response([
                'data' => [['kode_kec' => '127109', 'nama_kecamatan' => 'Medan Amplas']],
                'meta' => ['source' => 'Data uji'],
            ]),
            '*/postal-codes*' => Http::response([
                'data' => [[
                    'kode_pos' => '20149',
                ]],
                'meta' => ['source' => 'Data uji'],
            ]),
        ]);

        $this->actingAs($tenant->user)->getJson('/tenant-profile/regions/provinces')->assertOk()->assertJsonPath('data.0.name', 'Sumatera Utara');
        $this->getJson('/tenant-profile/regions/regencies?parent=12')->assertOk()->assertJsonPath('data.0.name', 'Kota Medan');
        $this->getJson('/tenant-profile/regions/districts?parent=1271')->assertOk()->assertJsonPath('data.0.name', 'Medan Amplas');
        $this->getJson('/tenant-profile/regions/postal-codes?parent=127109')->assertOk()->assertJsonPath('data.0.code', '20149');
        $this->getJson('/tenant-profile/regions/districts?parent=12')->assertUnprocessable();
        Http::assertSentCount(4);
    }

    public function test_registration_rejects_business_cluster_outside_official_options(): void
    {
        $payload = $this->payload();
        $payload['jenisProduk'] = 'Kategori Buatan Sendiri';

        $this->actingAs(User::factory()->create())
            ->post('/form-pendaftaran/'.$this->schedule->id, $payload)
            ->assertSessionHasErrors('jenisProduk');
    }

    public function test_product_upload_edit_delete_and_other_tenant_access(): void
    {
        $tenant = $this->tenant();
        $this->actingAs($tenant->user)->post('/tenant-profile/products', ['photos' => [['file' => $this->image('produk.png'), 'description' => 'Produk pertama']]])->assertSessionHasNoErrors();
        $photo = $tenant->fresh()->product_photos[0];
        $this->patch('/tenant-profile/products/'.$photo['id'], ['description' => 'Deskripsi baru'])->assertSessionHasNoErrors();
        $this->assertSame('Deskripsi baru', $tenant->fresh()->product_photos[0]['description']);
        $other = $this->tenant();
        $this->actingAs($other->user)->delete('/tenant-profile/products/'.$photo['id'])->assertNotFound();
        $this->actingAs($tenant->user)->delete('/tenant-profile/products/'.$photo['id'])->assertSessionHasNoErrors();
        $this->assertSame([], $tenant->fresh()->product_photos);
        Storage::disk('local')->assertMissing($photo['path']);
    }

    public function test_invalid_images_and_social_fields_are_rejected(): void
    {
        $tenant = $this->tenant();
        $this->actingAs($tenant->user)->patch('/tenant-profile', ['description' => 'Usaha', 'logo' => UploadedFile::fake()->create('bad.svg', 10), 'socialMedia' => [['type' => 'unknown', 'value' => 'test']]])->assertSessionHasErrors(['logo', 'socialMedia.0.type']);
        $this->assertNull($tenant->fresh()->logo_path);
    }
}
