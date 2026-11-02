<?php

namespace Tests\Feature;

use App\Models\FormPendaftaran;
use App\Models\InkubisDocument;
use App\Models\InkubisProgram;
use App\Models\InkubisStage;
use App\Models\InkubisTenant;
use App\Models\JadwalPendaftaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->staff = User::factory()->create(['role' => 'staff']);
        $this->stage = new InkubisStage;
        $this->stage->tahapan_inkubasi = 'Pra-Inkubasi';
        $this->stage->save();
        $this->program = new InkubisProgram;
        $this->program->forceFill(['tahapan_inkubasi_id' => $this->stage->id, 'nama_program' => 'Program Uji', 'deskripsi' => 'Program', 'tanggal_penyelenggaraan' => now(), 'pra_kewirausahaan' => false])->save();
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

    public function test_registration_to_admission_is_one_complete_flow(): void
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

    public function test_rejection_requires_reason_and_is_visible_only_to_owner(): void
    {
        $form = $this->registration();
        $this->actingAs($this->admin)->patch('/registrations/'.$form->id.'/decision', ['status' => 'rejected'])->assertSessionHasErrors('rejection_reason');
        $this->patch('/registrations/'.$form->id.'/decision', ['status' => 'rejected', 'rejection_reason' => 'Dokumen belum lengkap.'])->assertSessionHasNoErrors();
        $this->assertSame('user', $form->user->fresh()->role);
        $this->actingAs($form->user)->get('/')->assertInertia(fn (Assert $p) => $p->where('myRegistrations.0.rejection_reason', 'Dokumen belum lengkap.'));
        $this->actingAs(User::factory()->create())->get('/')->assertInertia(fn (Assert $p) => $p->has('myRegistrations', 0));
    }

    public function test_repeat_decision_and_non_admin_decision_are_rejected(): void
    {
        $form = $this->registration();
        $this->actingAs($form->user)->patch('/registrations/'.$form->id.'/decision', ['status' => 'accepted'])->assertForbidden();
        $this->actingAs($this->admin)->patch('/registrations/'.$form->id.'/decision', ['status' => 'accepted'])->assertSessionHasNoErrors();
        $this->patch('/registrations/'.$form->id.'/decision', ['status' => 'rejected', 'rejection_reason' => 'Ubah'])->assertSessionHasErrors('decision');
        $this->assertDatabaseCount('inkubis_tenants', 1);
        $this->assertSame('accepted', $form->fresh()->status);
    }

    public function test_admission_never_overwrites_protected_roles_or_existing_tenant(): void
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

    public function test_admission_failure_rolls_back_tenant_and_role(): void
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
        $disk->shouldReceive('put')->andReturn(false);
        Storage::shouldReceive('disk')->with('google')->andReturn($disk);
        $this->actingAs($tenant->user)->delete('/documents/'.$doc->id)->assertSessionHasErrors('storage');
        $this->assertDatabaseHas('inkubis_documents', ['id' => $doc->id]);
        $this->post('/documents', ['title' => 'Laporan', 'program_id' => $this->program->id, 'stage_id' => $this->stage->id, 'visibility' => 'Tenant', 'file' => UploadedFile::fake()->create('laporan.pdf', 10, 'application/pdf')])->assertSessionHasErrors('storage');
        $this->assertDatabaseCount('inkubis_documents', 1);
    }

    public function test_staff_phase_and_tenant_are_scoped_to_program(): void
    {
        $tenant = $this->tenant();
        $this->document($tenant);
        $otherProgram = $this->program->replicate();
        $otherProgram->nama_program = 'Lain';
        $otherProgram->save();
        $this->actingAs($this->staff)->get('/staff/program/'.$otherProgram->id.'/stage/'.$this->stage->id)->assertInertia(fn (Assert $p) => $p->has('documents', 0));
        $this->get('/staff/program/'.$otherProgram->id.'/tenant/'.$tenant->id)->assertNotFound();
        $this->get('/staff/program/'.$this->program->id.'/stage/'.$this->stage->id)->assertInertia(fn (Assert $p) => $p->has('documents', 1));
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
