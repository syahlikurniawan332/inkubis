<?php

namespace Tests\Feature;

use App\Models\FormPendaftaran;
use App\Models\InkubisProgram;
use App\Models\InkubisStage;
use App\Models\InkubisTenant;
use App\Models\JadwalPendaftaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Tests\TestCase;

class InkubisFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function program(string $name = 'Program Uji', string $stageName = 'Pra-Kewirausahaan'): InkubisProgram
    {
        $stage = new InkubisStage;
        $stage->tahapan_inkubasi = $stageName;
        $stage->save();
        $program = new InkubisProgram;
        $program->forceFill([
            'tahapan_inkubasi_id' => $stage->id,
            'nama_program' => $name,
            'deskripsi' => 'Deskripsi program',
            'tanggal_penyelenggaraan' => now(),
            'pra_kewirausahaan' => $stageName === 'Pra-Kewirausahaan',
        ])->save();

        return $program;
    }

    private function schedule(InkubisProgram $program): JadwalPendaftaran
    {
        $schedule = new JadwalPendaftaran;
        $schedule->forceFill([
            'inkubis_program_id' => $program->id,
            'tanggal_buka' => now()->subDay(),
            'tanggal_tutup' => now()->addDay(),
            'status' => 'buka',
        ])->save();

        return $schedule;
    }

    private function tenant(User $user, InkubisProgram $program, string $name): InkubisTenant
    {
        $tenant = new InkubisTenant;
        $tenant->forceFill([
            'user_id' => $user->id,
            'inkubis_program_id' => $program->id,
            'nama_tenant' => $name,
            'jenis_produk' => 'Makanan & Minuman',
            'deskripsi' => 'Deskripsi '.$name,
        ])->save();

        return $tenant;
    }

    private function registration(): array
    {
        return [
            'namaTenant' => 'Usaha Uji',
            'jenisProduk' => 'Makanan & Minuman',
            'deskripsi' => 'Produk makanan',
            'email' => 'usaha@example.com',
            'noHp' => '08123456789',
            'dokumen' => UploadedFile::fake()->create('proposal.pdf', 20, 'application/pdf'),
        ];
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'super_admin']);
    }

    public function test_tenant_relation_and_profile_follow_user_id(): void
    {
        $program = $this->program();
        $first = User::factory()->create(['role' => 'tenant']);
        $second = User::factory()->create(['role' => 'tenant']);
        $secondTenant = $this->tenant($second, $program, 'Usaha Kedua');
        $this->tenant($first, $program, 'Usaha Pertama');
        $this->assertSame($secondTenant->id, $second->tenant->id);
        $this->actingAs($second)->get('/tenant-profile')->assertInertia(fn (Assert $page) => $page
            ->component('Tenant/Profile')->where('tenantProfile.businessName', 'Usaha Kedua'));
    }

    public function test_profile_update_cannot_target_another_tenant(): void
    {
        $program = $this->program();
        $owner = User::factory()->create(['role' => 'tenant']);
        $other = User::factory()->create(['role' => 'tenant']);
        $ownTenant = $this->tenant($owner, $program, 'Sendiri');
        $otherTenant = $this->tenant($other, $program, 'Lain');
        $this->actingAs($owner)->patch('/tenant-profile', [
            'description' => 'Deskripsi diperbarui', 'tenant_id' => $otherTenant->id, 'user_id' => $other->id,
        ])->assertRedirect('/tenant-profile');
        $this->assertSame('Deskripsi diperbarui', $ownTenant->fresh()->deskripsi);
        $this->assertSame('Deskripsi Lain', $otherTenant->fresh()->deskripsi);
    }

    public function test_unassigned_tenant_has_no_example_profile(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'tenant']))->get('/tenant-profile')
            ->assertOk()->assertInertia(fn (Assert $page) => $page->where('tenant', null));
    }

    public function test_registration_saves_contact_and_unique_uploaded_path(): void
    {
        Storage::fake('google');
        $schedule = $this->schedule($this->program());
        $user = User::factory()->create();
        $data = $this->registration();
        $this->actingAs($user)->post('/form-pendaftaran/'.$schedule->id, $data)
            ->assertRedirect(route('applications.show', 1))->assertSessionHas('success');
        $form = FormPendaftaran::firstOrFail();
        $this->assertSame($user->id, $form->user_id);
        $this->assertSame($schedule->inkubis_program_id, $form->inkubis_program_id);
        $this->assertSame('usaha@example.com', $form->email);
        $this->assertSame('08123456789', $form->no_hp);
        $this->assertSame('proposal.pdf', $form->dokumen_original_name);
        Storage::disk('google')->assertExists($form->dokumen_pendukungan);
        $this->assertNotSame('Program Uji/DokumenPendaftaran/proposal.pdf', $form->dokumen_pendukungan);
    }

    public function test_registration_requires_valid_contact_and_document(): void
    {
        $schedule = $this->schedule($this->program());
        $this->actingAs(User::factory()->create())->post('/form-pendaftaran/'.$schedule->id, [])
            ->assertSessionHasErrors(['namaTenant', 'jenisProduk', 'deskripsi', 'email', 'noHp', 'dokumen']);
        $this->assertDatabaseCount('form_pendaftarans', 0);
    }

    public function test_registration_rejects_unsupported_and_oversized_files(): void
    {
        $schedule = $this->schedule($this->program());
        $user = User::factory()->create();
        foreach ([UploadedFile::fake()->create('script.exe', 10), UploadedFile::fake()->create('large.pdf', 11000, 'application/pdf')] as $file) {
            $this->actingAs($user)->post('/form-pendaftaran/'.$schedule->id, [...$this->registration(), 'dokumen' => $file])
                ->assertSessionHasErrors('dokumen');
        }
        $this->assertDatabaseCount('form_pendaftarans', 0);
    }

    public function test_failed_upload_does_not_save_registration(): void
    {
        $schedule = $this->schedule($this->program());
        $disk = Mockery::mock();
        $disk->shouldReceive('directoryExists')->once()->andReturn(false);
        $disk->shouldReceive('makeDirectory')->once()->andReturn(true);
        $disk->shouldReceive('put')->once()->andReturn(false);
        $disk->shouldReceive('delete')->once()->andReturn(true);
        Storage::shouldReceive('disk')->with('google')->andReturn($disk);
        $this->actingAs(User::factory()->create())->post('/form-pendaftaran/'.$schedule->id, $this->registration())
            ->assertSessionHasErrors('dokumen')->assertSessionMissing('success');
        $this->assertDatabaseCount('form_pendaftarans', 0);
    }

    public function test_closed_future_and_expired_schedules_reject_direct_access(): void
    {
        $schedule = $this->schedule($this->program());
        $user = User::factory()->create();
        foreach ([
            ['status' => 'tutup'],
            ['status' => 'buka', 'tanggal_buka' => now()->addDay(), 'tanggal_tutup' => now()->addDays(2)],
            ['tanggal_buka' => now()->subDays(2), 'tanggal_tutup' => now()->subDay()],
        ] as $values) {
            $schedule->forceFill($values)->save();
            $this->actingAs($user)->get('/form-pendaftaran/'.$schedule->id)->assertForbidden();
            $this->post('/form-pendaftaran/'.$schedule->id, $this->registration())->assertForbidden();
        }
        $this->assertDatabaseCount('form_pendaftarans', 0);
    }

    public function test_home_shows_only_a_current_open_schedule(): void
    {
        $schedule = $this->schedule($this->program());
        $schedule->tanggal_tutup = now()->subHour();
        $schedule->save();
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('programOpen', null));
        $schedule->refresh();
        $schedule->tanggal_tutup = now()->addHour();
        $schedule->status = 'buka';
        $schedule->save();
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('programOpen.id', $schedule->id));
    }

    public function legacy_super_admin_alone_manages_users_while_admin_keeps_program_access(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/admin-dashboard')->assertOk();
        $this->get('/kelola-user')->assertForbidden();
        $this->get('/kelola-program')->assertOk();

        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($superAdmin)->get('/admin-dashboard')->assertOk();
        $this->get('/kelola-user')->assertOk();
        $this->get('/kelola-program')->assertOk();

        $this->actingAs(User::factory()->create())->get('/kelola-user')->assertForbidden();
        $this->patch('/tenant-profile', ['description' => 'Coba'])->assertForbidden();
    }

    public function legacy_super_admin_can_assign_admin_and_staff_but_not_tenant_or_super_admin(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)->patch('/kelola-user/'.$user->id.'/update-role', [
            'role' => 'staff',
        ])->assertForbidden();
        $this->assertSame('user', $user->fresh()->role);

        $this->actingAs($superAdmin)->patch('/kelola-user/'.$user->id.'/update-role', [
            'role' => 'staff',
        ])->assertSessionHasNoErrors();
        $this->assertSame('staff', $user->fresh()->role);

        $this->patch('/kelola-user/'.$user->id.'/update-role', ['role' => 'admin'])->assertSessionHasNoErrors();
        $this->assertSame('admin', $user->fresh()->role);

        $this->patch('/kelola-user/'.$user->id.'/update-role', ['role' => 'tenant'])->assertSessionHasErrors('role');
        $this->assertSame('admin', $user->fresh()->role);

        $this->patch('/kelola-user/'.$user->id.'/update-role', ['role' => 'super_admin'])->assertSessionHasErrors('role');
        $this->assertSame('admin', $user->fresh()->role);
    }

    public function legacy_super_admin_and_tenant_accounts_are_protected_from_manual_role_changes(): void
    {
        $actor = User::factory()->create(['role' => 'super_admin']);
        $protected = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($actor)->patch('/kelola-user/'.$protected->id.'/update-role', ['role' => 'user'])
            ->assertSessionHasErrors('role');
        $this->delete('/kelola-user/'.$protected->id.'/delete')->assertSessionHasErrors('user');
        $this->assertDatabaseHas('users', ['id' => $protected->id, 'role' => 'super_admin']);

        $program = $this->program();
        $tenantUser = User::factory()->create(['role' => 'tenant']);
        $this->tenant($tenantUser, $program, 'Tenant Dilindungi');
        $this->patch('/kelola-user/'.$tenantUser->id.'/update-role', ['role' => 'user'])
            ->assertSessionHasErrors('role');
        $this->assertSame('tenant', $tenantUser->fresh()->role);
    }

    public function legacy_super_admin_can_create_update_and_delete_internal_accounts(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($superAdmin)->post('/kelola-user', [
            'name' => 'Admin Program',
            'email' => 'Admin.Program@Example.com',
            'role' => 'admin',
            'password' => 'Password-Aman-123',
            'password_confirmation' => 'Password-Aman-123',
        ])->assertSessionHasNoErrors();

        $account = User::where('email', 'admin.program@example.com')->firstOrFail();
        $this->assertSame('admin', $account->role);
        $this->assertTrue(Hash::check('Password-Aman-123', $account->password));

        $this->patch('/kelola-user/'.$account->id.'/update-role', [
            'name' => 'Staf Pendamping',
            'email' => 'staf@example.com',
            'role' => 'staff',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', [
            'id' => $account->id,
            'name' => 'Staf Pendamping',
            'email' => 'staf@example.com',
            'role' => 'staff',
        ]);

        $this->delete('/kelola-user/'.$account->id.'/delete')->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('users', ['id' => $account->id]);
    }

    public function legacy_only_super_admin_can_create_internal_accounts_and_protected_roles_are_rejected(): void
    {
        $payload = [
            'name' => 'Pegawai Baru',
            'email' => 'pegawai@example.com',
            'role' => 'staff',
            'password' => 'Password-Aman-123',
            'password_confirmation' => 'Password-Aman-123',
        ];

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post('/kelola-user', $payload)->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'pegawai@example.com']);

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->post('/kelola-user', [...$payload, 'role' => 'tenant'])->assertSessionHasErrors('role');
        $this->post('/kelola-user', [...$payload, 'role' => 'super_admin'])->assertSessionHasErrors('role');
    }

    public function test_program_creation_resolves_stage_by_name(): void
    {
        Storage::fake('google');
        $stage = new InkubisStage;
        $stage->forceFill(['id' => 15, 'tahapan_inkubasi' => 'Pra-Kewirausahaan'])->save();
        $this->actingAs($this->admin())->post('/add-program', [
            'nama' => 'Program Baru', 'deskripsi' => 'Deskripsi', 'tanggal' => '2026-11-01',
        ])->assertRedirect('/kelola-program');
        $this->assertDatabaseHas('inkubis_programs', [
            'nama_program' => 'Program Baru',
            'tahapan_inkubasi_id' => 15,
            'pra_kewirausahaan' => true,
        ]);
    }

    public function test_program_creation_fails_cleanly_when_drive_fails(): void
    {
        $this->program();
        $disk = Mockery::mock();
        $disk->shouldReceive('directoryExists')->once()->andReturn(false);
        $disk->shouldReceive('makeDirectory')->once()->andReturn(false);
        Storage::shouldReceive('disk')->with('google')->andReturn($disk);
        $this->actingAs($this->admin())->post('/add-program', [
            'nama' => 'Program Gagal', 'deskripsi' => 'Deskripsi', 'tanggal' => '2026-11-01', 'isPraKewirausahaan' => false,
        ])->assertSessionHasErrors('storage');
        $this->assertDatabaseMissing('inkubis_programs', ['nama_program' => 'Program Gagal']);
    }

    public function test_program_edit_without_rename_does_not_require_drive(): void
    {
        $program = $this->program();
        $otherStage = new InkubisStage;
        $otherStage->forceFill(['tahapan_inkubasi' => 'Masa-Inkubasi'])->save();
        Storage::shouldReceive('disk')->never();
        $this->actingAs($this->admin())->patch('/update-program/'.$program->id, [
            'nama' => $program->nama_program, 'deskripsi' => 'Baru', 'tanggal' => '2026-11-01',
            'idTahapan' => $otherStage->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame('Baru', $program->fresh()->deskripsi);
        $this->assertSame('Pra-Kewirausahaan', $program->fresh()->stage->tahapan_inkubasi);
    }

    public function test_failed_folder_rename_keeps_program_unchanged(): void
    {
        $program = $this->program();
        $disk = Mockery::mock();
        $disk->shouldReceive('directoryExists')->once()->andReturn(false);
        $disk->shouldReceive('move')->once()->andReturn(false);
        Storage::shouldReceive('disk')->with('google')->andReturn($disk);
        $this->actingAs($this->admin())->patch('/update-program/'.$program->id, [
            'nama' => 'Nama Baru', 'deskripsi' => 'Baru', 'tanggal' => '2026-11-01',
            'isPraKewirausahaan' => false, 'idTahapan' => $program->tahapan_inkubasi_id,
        ])->assertSessionHasErrors('storage');
        $this->assertSame('Program Uji', $program->fresh()->nama_program);
    }

    public function test_schedule_update_validates_dates_and_returns_redirect(): void
    {
        $schedule = $this->schedule($this->program());
        $this->actingAs($this->admin())->put('/pendaftaran-program/'.$schedule->id, [
            'tanggal_buka' => '2026-11-02', 'tanggal_tutup' => '2026-11-01', 'status' => 'buka',
        ])->assertSessionHasErrors('tanggal_tutup');
        $this->put('/pendaftaran-program/'.$schedule->id, [
            'tanggal_buka' => '2026-11-01', 'tanggal_tutup' => '2026-11-02', 'status' => 'tutup',
        ])->assertRedirect('/kelola-program');
        $this->assertSame('tutup', $schedule->fresh()->status);
    }

    public function test_pre_entrepreneurship_program_can_open_registration_and_receive_an_application(): void
    {
        Storage::fake('google');
        $program = $this->program('Program Pra-Kewirausahaan', 'Pra-Kewirausahaan');
        $this->actingAs($this->admin())->post('/pendaftaran-program', [
            'program_id' => $program->id,
            'tanggal_buka' => now()->subMinute()->format('Y-m-d H:i:s'),
            'tanggal_tutup' => now()->addDay()->format('Y-m-d H:i:s'),
            'status' => 'buka',
        ])->assertRedirect('/kelola-program')->assertSessionHasNoErrors();

        $schedule = JadwalPendaftaran::firstOrFail();
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('programOpen.id', $schedule->id)
            ->where('programOpen.inkubis.nama_program', 'Program Pra-Kewirausahaan'));

        $user = User::factory()->create();
        $this->actingAs($user)->get('/form-pendaftaran/'.$schedule->id)->assertOk();
        $this->post('/form-pendaftaran/'.$schedule->id, $this->registration())
            ->assertRedirect(route('applications.show', 1));
        $this->assertDatabaseHas('form_pendaftarans', [
            'user_id' => $user->id,
            'inkubis_program_id' => $program->id,
            'current_stage' => 'documents',
        ]);
        $this->assertSame('Pra-Kewirausahaan', $program->fresh()->stage->tahapan_inkubasi);
    }

    public function test_expired_registration_automatically_starts_pre_incubation(): void
    {
        $program = $this->program('Program Transisi', 'Pra-Kewirausahaan');
        $preIncubation = new InkubisStage;
        $preIncubation->forceFill(['tahapan_inkubasi' => 'Pra-Inkubasi'])->save();
        $schedule = new JadwalPendaftaran;
        $schedule->forceFill([
            'inkubis_program_id' => $program->id,
            'tanggal_buka' => now()->subDays(2),
            'tanggal_tutup' => now()->subDay(),
            'status' => 'buka',
        ])->save();

        $this->actingAs($this->admin())->get('/kelola-program')->assertOk();

        $this->assertSame('tutup', $schedule->fresh()->status);
        $this->assertSame($preIncubation->id, $program->fresh()->tahapan_inkubasi_id);
        $this->assertFalse((bool) $program->fresh()->pra_kewirausahaan);
    }

    public function test_pre_incubation_program_can_reopen_registration_and_returns_to_pre_entrepreneurship(): void
    {
        $program = $this->program('Program Seleksi', 'Pra-Inkubasi');
        $preEntrepreneurship = new InkubisStage;
        $preEntrepreneurship->forceFill(['tahapan_inkubasi' => 'Pra-Kewirausahaan'])->save();

        $oldSchedule = new JadwalPendaftaran;
        $oldSchedule->forceFill([
            'inkubis_program_id' => $program->id,
            'tanggal_buka' => now()->subDays(4),
            'tanggal_tutup' => now()->subDays(2),
            'status' => 'tutup',
        ])->save();

        $this->actingAs($this->admin())->post('/pendaftaran-program', [
            'program_id' => $program->id,
            'tanggal_buka' => now()->subMinute()->format('Y-m-d H:i:s'),
            'tanggal_tutup' => now()->addDay()->format('Y-m-d H:i:s'),
            'status' => 'buka',
        ])->assertSessionHasNoErrors()->assertRedirect('/kelola-program');

        $this->assertSame($preEntrepreneurship->id, $program->fresh()->tahapan_inkubasi_id);
        $this->assertTrue((bool) $program->fresh()->pra_kewirausahaan);
    }

    public function test_registration_cannot_open_after_the_pre_incubation_stages(): void
    {
        $program = $this->program('Program Masa Inkubasi', 'Masa-Inkubasi');
        $this->actingAs($this->admin())->post('/pendaftaran-program', [
            'program_id' => $program->id,
            'tanggal_buka' => now()->subMinute()->format('Y-m-d H:i:s'),
            'tanggal_tutup' => now()->addDay()->format('Y-m-d H:i:s'),
            'status' => 'buka',
        ])->assertSessionHasErrors('program_id');
        $this->assertDatabaseCount('jadwal_pendaftaran', 0);
    }

    public function test_dashboard_totals_come_from_stored_records(): void
    {
        $program = $this->program();
        $this->schedule($program);
        $this->tenant(User::factory()->create(['role' => 'tenant']), $program, 'Tenant Asli');
        $this->actingAs($this->admin())->get('/admin-dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('totals.tenants', 1)->where('totals.programs', 1)
            ->where('totals.registrations', 0)->where('totals.openRegistrations', 1)
            ->has('registrations.data', 0));
    }

    public function test_database_failure_cleans_up_uploaded_registration(): void
    {
        Storage::fake('google');
        $schedule = $this->schedule($this->program());
        FormPendaftaran::creating(function () {
            throw new \RuntimeException('Database gagal');
        });
        try {
            $this->actingAs(User::factory()->create())->post('/form-pendaftaran/'.$schedule->id, $this->registration())
                ->assertSessionHasErrors('dokumen')->assertSessionMissing('success');
            $this->assertDatabaseCount('form_pendaftarans', 0);
            $this->assertSame([], Storage::disk('google')->allFiles());
        } finally {
            FormPendaftaran::flushEventListeners();
        }
    }

    private function folderDisk(string $relativeFile)
    {
        $disk = Storage::fake('google');
        $adapter = Mockery::mock();
        $adapter->shouldReceive('directoryExists')->andReturnUsing(fn ($path) => $disk->directoryExists($path));
        $adapter->shouldReceive('move')->andReturnUsing(fn ($source, $target) => $disk->move($source.'/'.$relativeFile, $target.'/'.$relativeFile));
        Storage::shouldReceive('disk')->with('google')->andReturn($adapter);

        return $disk;
    }

    public function test_program_rename_updates_registered_file_paths(): void
    {
        $disk = $this->folderDisk('DokumenPendaftaran/proposal.pdf');
        $program = $this->program();
        $disk->put('Program Uji/DokumenPendaftaran/proposal.pdf', 'isi');
        $form = new FormPendaftaran;
        $form->forceFill([
            'inkubis_program_id' => $program->id, 'user_id' => User::factory()->create()->id,
            'nama_tenant' => 'Usaha', 'jenis_produk' => 'Makanan & Minuman', 'deskripsi' => 'Deskripsi',
            'dokumen_pendukungan' => 'Program Uji/DokumenPendaftaran/proposal.pdf',
        ])->save();
        $this->actingAs($this->admin())->patch('/update-program/'.$program->id, [
            'nama' => 'Nama Baru', 'deskripsi' => 'Baru', 'tanggal' => '2026-11-01',
            'isPraKewirausahaan' => false, 'idTahapan' => $program->tahapan_inkubasi_id,
        ])->assertSessionHasNoErrors();
        $this->assertSame('Nama Baru/DokumenPendaftaran/proposal.pdf', $form->fresh()->dokumen_pendukungan);
        $disk->assertExists($form->fresh()->dokumen_pendukungan);
    }

    public function test_database_failure_after_rename_restores_original_folder(): void
    {
        $disk = $this->folderDisk('proposal.pdf');
        $program = $this->program();
        $disk->put('Program Uji/proposal.pdf', 'isi');
        $reachedSave = false;
        InkubisProgram::updating(function () use (&$reachedSave) {
            $reachedSave = true;
            throw new \RuntimeException('Database gagal');
        });
        try {
            $this->actingAs($this->admin())->patch('/update-program/'.$program->id, [
                'nama' => 'Nama Baru', 'deskripsi' => 'Baru', 'tanggal' => '2026-11-01',
                'isPraKewirausahaan' => false, 'idTahapan' => $program->tahapan_inkubasi_id,
            ])->assertSessionHasErrors('storage');
            $this->assertTrue($reachedSave);
            $this->assertSame('Program Uji', $program->fresh()->nama_program);
            $disk->assertExists('Program Uji/proposal.pdf');
            $disk->assertMissing('Nama Baru/proposal.pdf');
        } finally {
            InkubisProgram::flushEventListeners();
        }
    }

    public function test_program_name_cannot_be_a_nested_path_or_duplicate(): void
    {
        $program = $this->program();
        foreach (['folder/subfolder', 'folder\\subfolder', '..', $program->nama_program] as $name) {
            $this->actingAs($this->admin())->post('/add-program', [
                'nama' => $name, 'deskripsi' => 'Deskripsi', 'tanggal' => '2026-11-01', 'isPraKewirausahaan' => false,
            ])->assertSessionHasErrors('nama');
        }
        $this->assertDatabaseCount('inkubis_programs', 1);
    }

    public function test_program_with_tenant_cannot_be_cascade_deleted(): void
    {
        $program = $this->program();
        $tenant = $this->tenant(User::factory()->create(), $program, 'Tetap Ada');
        $this->actingAs($this->admin())->delete('/delete-program/'.$program->id)->assertSessionHasErrors('program');
        $this->assertDatabaseHas('inkubis_programs', ['id' => $program->id]);
        $this->assertDatabaseHas('inkubis_tenants', ['id' => $tenant->id]);
    }
}
