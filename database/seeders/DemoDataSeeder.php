<?php

namespace Database\Seeders;

use App\Models\FormPendaftaran;
use App\Models\InkubisProgram;
use App\Models\InkubisRegistrationStage;
use App\Models\InkubisStage;
use App\Models\InkubisTenant;
use App\Models\JadwalPendaftaran;
use App\Models\PostIncubationPeriod;
use App\Models\PostIncubationReport;
use App\Models\TenantStageTransition;
use App\Models\User;
use App\Support\DriveDirectory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Throwable;

class DemoDataSeeder extends Seeder
{
    private const PASSWORD = 'DemoInkubis2026!';
    private const EMAIL_DOMAIN = 'demo.inkubis.test';
    private const PROGRAM_NAMES = ['Program Inkubasi IKM 2026', 'Program Inkubasi IKM 2027'];

    public function run(): void
    {
        $this->clearExistingDemo();

        try {
            [$programs, $documentPaths] = DB::transaction(fn () => $this->seedDatabase());
            $this->seedDrive($programs, $documentPaths);
        } catch (Throwable $exception) {
            $this->clearExistingDemo();
            throw $exception;
        }

        $this->command?->newLine();
        $this->command?->info('Data demo ringkas INBIS berhasil dibuat.');
        $this->command?->line('6 pendaftar, 1 tenant inkubasi, dan 1 tenant pasca-inkubasi.');
        $this->command?->line('Password seluruh akun demo: '.self::PASSWORD);
    }

    private function seedDatabase(): array
    {
        $admin = User::query()->where('role', 'super_admin')->firstOrFail();
        $stages = InkubisStage::query()->pluck('id', 'tahapan_inkubasi');

        $alumniProgram = $this->createProgram(
            self::PROGRAM_NAMES[0],
            'Program angkatan 2026 yang telah memasuki masa pemantauan pasca-inkubasi.',
            $stages[InkubisProgram::STAGE_POST_INCUBATION],
            today()->subYear(),
        );
        $activeProgram = $this->createProgram(
            self::PROGRAM_NAMES[1],
            'Program angkatan 2027 dengan satu tenant aktif dan calon tenant pada beberapa tahap seleksi.',
            $stages[InkubisProgram::STAGE_INCUBATION],
            today()->subMonths(2),
        );

        $alumniSchedule = $this->createSchedule($alumniProgram, today()->subMonths(18), today()->subMonths(16));
        $activeSchedule = $this->createSchedule($activeProgram, today()->subMonths(5), today()->subMonths(3));

        $registrations = [];
        $documentPaths = [];
        $candidates = [
            [$alumniProgram, $alumniSchedule, 'Kopi Toba Lestari', 'Makanan & Minuman', 'Maria Sinaga', 'accepted'],
            [$alumniProgram, $alumniSchedule, 'Kriya Karet Deli', 'Olahan Karet', 'Bima Siregar', 'rejected'],
            [$alumniProgram, $alumniSchedule, 'Herbal Sumut Sehat', 'Kimia', 'Nadia Tarigan', 'awaiting_final'],
            [$activeProgram, $activeSchedule, 'Bika Ambon Cendana', 'Makanan & Minuman', 'Budi Santoso', 'accepted'],
            [$activeProgram, $activeSchedule, 'Palma Care Medan', 'Olahan Sawit', 'Sari Wulandari', 'field_validation'],
            [$activeProgram, $activeSchedule, 'Sambal Andaliman Kita', 'Makanan & Minuman', 'Ayu Lestari', 'documents'],
        ];

        foreach ($candidates as $index => [$program, $schedule, $business, $cluster, $owner, $scenario]) {
            $user = $this->createUser(
                sprintf('peserta%02d@%s', $index + 1, self::EMAIL_DOMAIN),
                $owner,
                $scenario === 'accepted' ? 'tenant' : 'user',
            );
            $registration = $this->createRegistration(
                $user,
                $program,
                $schedule,
                $admin,
                $business,
                $cluster,
                $scenario,
                now()->subMonths(15 - ($index * 2)),
            );
            $registrations[$index] = $registration;
            $documentPaths[] = $registration->dokumen_pendukungan;
        }

        $postTenant = $this->createTenant(
            $registrations[0], $alumniProgram, $stages[InkubisProgram::STAGE_POST_INCUBATION],
            'Kopi Toba Lestari', 'Makanan & Minuman', 2017, 9,
            'Kopi sangrai dan bubuk kopi dari kawasan Danau Toba.',
        );
        $this->createTenant(
            $registrations[3], $activeProgram, $stages[InkubisProgram::STAGE_INCUBATION],
            'Bika Ambon Cendana', 'Makanan & Minuman', 2020, 5,
            'Bika Ambon premium dengan bahan baku lokal dan pemasaran digital.',
        );

        TenantStageTransition::query()->create([
            'inkubis_tenant_id' => $postTenant->id,
            'from_stage_id' => $stages[InkubisProgram::STAGE_INCUBATION],
            'to_stage_id' => $stages[InkubisProgram::STAGE_POST_INCUBATION],
            'effective_on' => today()->subMonths(8),
            'status' => 'applied',
            'notes' => 'Tenant telah menyelesaikan masa inkubasi dan masuk pemantauan alumni.',
            'decided_by' => $admin->id,
            'decided_at' => now()->subMonths(8)->subDays(7),
            'applied_at' => now()->subMonths(8),
        ]);

        $periodStart = today()->startOfMonth()->subMonths(6);
        foreach ([0, 1] as $periodIndex) {
            $startsOn = $periodStart->copy()->addMonths($periodIndex * 3);
            $endsOn = $startsOn->copy()->addMonths(3)->subDay();
            $period = PostIncubationPeriod::query()->create([
                'inkubis_program_id' => $alumniProgram->id,
                'name' => 'Triwulan '.($periodIndex + 1).' · '.$startsOn->format('M Y').'–'.$endsOn->format('M Y'),
                'starts_on' => $startsOn,
                'ends_on' => $endsOn,
                'due_on' => $endsOn->copy()->addDays(10),
                'is_active' => true,
                'created_by' => $admin->id,
            ]);

            PostIncubationReport::query()->create([
                'post_incubation_period_id' => $period->id,
                'inkubis_tenant_id' => $postTenant->id,
                'status' => 'verified',
                'revenue_amount' => 48000000 + ($periodIndex * 7000000),
                'production_quantity' => 720 + ($periodIndex * 90),
                'production_unit' => 'kg',
                'sold_quantity' => 650 + ($periodIndex * 85),
                'employee_count' => 9 + $periodIndex,
                'achievements' => $periodIndex === 0
                    ? 'Menambah lima reseller dan memperbaiki kemasan produk.'
                    : 'Penjualan antarkota meningkat dan kapasitas produksi bertambah.',
                'obstacles' => 'Harga bahan baku dan biaya pengiriman masih berfluktuasi.',
                'assistance_needs' => 'Pendampingan pengendalian biaya dan perluasan distribusi.',
                'additional_notes' => 'Data demo untuk grafik perbandingan laporan.',
                'submitted_at' => $endsOn->copy()->addDays(4),
                'reviewed_by' => $admin->id,
                'reviewed_at' => $endsOn->copy()->addDays(6),
                'review_notes' => 'Data telah diperiksa dan dapat digunakan pada grafik perkembangan.',
            ]);
        }

        return [[$alumniProgram, $activeProgram], $documentPaths];
    }

    private function createProgram(string $name, string $description, int $stageId, Carbon $date): InkubisProgram
    {
        return InkubisProgram::query()->create([
            'tahapan_inkubasi_id' => $stageId,
            'tanggal_penyelenggaraan' => $date,
            'nama_program' => $name,
            'deskripsi' => $description,
            'pra_kewirausahaan' => false,
        ]);
    }

    private function createSchedule(InkubisProgram $program, Carbon $opensAt, Carbon $closesAt): JadwalPendaftaran
    {
        return JadwalPendaftaran::query()->create([
            'inkubis_program_id' => $program->id,
            'tanggal_buka' => $opensAt,
            'tanggal_tutup' => $closesAt,
            'status' => 'tutup',
        ]);
    }

    private function createUser(string $email, string $name, string $role): User
    {
        return User::query()->create([
            'name' => $name,
            'email' => $email,
            'email_verified_at' => now(),
            'password' => Hash::make(self::PASSWORD),
            'role' => $role,
        ]);
    }

    private function createRegistration(
        User $user,
        InkubisProgram $program,
        JadwalPendaftaran $schedule,
        User $admin,
        string $businessName,
        string $cluster,
        string $scenario,
        Carbon $submittedAt,
    ): FormPendaftaran {
        $status = match ($scenario) {
            'accepted' => 'accepted',
            'rejected' => 'rejected',
            'awaiting_final' => 'awaiting_final',
            default => 'in_review',
        };
        $currentStage = match ($scenario) {
            'accepted', 'rejected' => 'completed',
            'awaiting_final' => 'final_decision',
            'field_validation' => 'field_validation',
            default => 'documents',
        };
        $documentPath = DriveDirectory::registration($program, $user).'/proposal-'.$user->id.'.pdf';

        $registration = FormPendaftaran::query()->create([
            'jadwal_pendaftaran_id' => $schedule->id,
            'user_id' => $user->id,
            'inkubis_program_id' => $program->id,
            'nama_tenant' => $businessName,
            'jenis_produk' => $cluster,
            'deskripsi' => "Usaha {$businessName} yang mengikuti proses seleksi program INBIS.",
            'email' => $user->email,
            'no_hp' => '0813'.str_pad((string) $user->id, 8, '0', STR_PAD_LEFT),
            'dokumen_pendukungan' => $documentPath,
            'dokumen_original_name' => "Proposal {$businessName}.pdf",
            'status' => $status,
            'current_stage' => $currentStage,
            'rejection_reason' => $scenario === 'rejected' ? 'Validasi pasar dan kesiapan produksi belum memadai.' : null,
            'reviewed_by' => in_array($scenario, ['accepted', 'rejected'], true) ? $admin->id : null,
            'reviewed_at' => in_array($scenario, ['accepted', 'rejected'], true) ? $submittedAt->copy()->addDays(12) : null,
            'submitted_at' => $submittedAt,
            'accepted_at' => $scenario === 'accepted' ? $submittedAt->copy()->addDays(14) : null,
            'created_at' => $submittedAt,
            'updated_at' => $submittedAt,
        ]);

        $stageStatuses = match ($scenario) {
            'documents' => ['documents' => 'revision_required', 'interview' => 'pending', 'field_validation' => 'pending'],
            'field_validation' => ['documents' => 'passed', 'interview' => 'passed', 'field_validation' => 'scheduled'],
            'awaiting_final', 'accepted' => ['documents' => 'passed', 'interview' => 'passed', 'field_validation' => 'passed'],
            'rejected' => ['documents' => 'passed', 'interview' => 'failed', 'field_validation' => 'pending'],
        };

        foreach (InkubisRegistrationStage::STAGES as $stageName) {
            $stageStatus = $stageStatuses[$stageName];
            $reviewed = ! in_array($stageStatus, ['pending', 'in_progress'], true);
            $registration->stages()->create([
                'stage' => $stageName,
                'status' => $stageStatus,
                'scheduled_at' => $stageStatus === 'scheduled' ? $submittedAt->copy()->addDays(7) : null,
                'location' => $stageStatus === 'scheduled' ? 'Lokasi usaha '.$businessName : null,
                'public_notes' => $stageStatus === 'revision_required'
                    ? 'Lengkapi target pasar, kapasitas produksi, dan ringkasan penjualan.'
                    : null,
                'internal_notes' => 'Catatan internal data demo.',
                'reviewed_by' => $reviewed ? $admin->id : null,
                'reviewed_at' => $reviewed ? $submittedAt->copy()->addDays(5) : null,
            ]);
        }

        $registration->histories()->create([
            'actor_id' => $user->id,
            'event' => 'submitted',
            'stage' => 'documents',
            'status' => 'in_progress',
            'description' => 'Pendaftaran dan dokumen usaha berhasil dikirim.',
            'created_at' => $submittedAt,
            'updated_at' => $submittedAt,
        ]);

        return $registration;
    }

    private function createTenant(
        FormPendaftaran $registration,
        InkubisProgram $program,
        int $stageId,
        string $businessName,
        string $cluster,
        int $startedYear,
        int $employeeCount,
        string $description,
    ): InkubisTenant {
        return InkubisTenant::query()->create([
            'inkubis_program_id' => $program->id,
            'user_id' => $registration->user_id,
            'source_registration_id' => $registration->id,
            'tahapan_inkubasi_id' => $stageId,
            'nama_tenant' => $businessName,
            'brand_name' => $businessName,
            'jenis_produk' => $cluster,
            'deskripsi' => $description,
            'business_started_year' => $startedYear,
            'phone' => $registration->no_hp,
            'email' => $registration->email,
            'address' => 'Jl. Industri No. '.$registration->id.', Medan',
            'province' => 'Sumatera Utara',
            'province_code' => '12',
            'city' => 'Kota Medan',
            'city_code' => '1271',
            'district' => 'Medan Kota',
            'district_code' => '127101',
            'postal_code' => '20211',
            'legal_form' => 'CV',
            'legal_status' => 'terbit',
            'nib' => '1271'.str_pad((string) $registration->id, 9, '0', STR_PAD_LEFT),
            'tax_id' => null,
            'certifications' => ['halal', 'spp_irt'],
            'product_name' => $businessName,
            'product_market_status' => 'dipasarkan',
            'production_capacity_value' => 500,
            'production_capacity_unit' => 'kg/bulan',
            'technology_used' => 'Peralatan produksi semiotomatis dan pencatatan stok digital sederhana.',
            'competitive_advantage' => 'Bahan baku lokal, kontrol kualitas, dan identitas merek yang konsisten.',
            'target_market' => 'Konsumen perkotaan, toko oleh-oleh, reseller, dan pelanggan bisnis.',
            'marketing_channels' => ['toko_fisik', 'marketplace', 'media_sosial'],
            'monthly_revenue_range' => '25_100',
            'employee_count' => $employeeCount,
            'business_goals' => 'Meningkatkan kapasitas produksi dan memperluas pasar antarkota.',
            'incubation_needs' => ['pemasaran', 'keuangan', 'business_matching'],
            'social_media' => [['type' => 'instagram', 'value' => '@'.strtolower(str_replace(' ', '', $businessName))]],
            'product_photos' => [],
        ]);
    }

    private function seedDrive(array $programs, array $documentPaths): void
    {
        $disk = Storage::disk('google');
        foreach ($programs as $program) {
            foreach (DriveDirectory::structure($program) as $directory) {
                if (! $disk->directoryExists($directory) && ! $disk->makeDirectory($directory)) {
                    throw new \RuntimeException("Folder demo gagal dibuat: {$directory}");
                }
            }
        }

        $content = base64_decode('JVBERi0xLjQKMSAwIG9iago8PC9UeXBlIC9DYXRhbG9nIC9QYWdlcyAyIDAgUj4+CmVuZG9iagoyIDAgb2JqCjw8L1R5cGUgL1BhZ2VzIC9LaWRzWzMgMCBSXS9Db3VudCAxPj4KZW5kb2JqCjMgMCBvYmoKPDwvVHlwZSAvUGFnZSAvUGFyZW50IDIgMCBSIC9NZWRpYUJveFswIDAgNTk1IDg0Ml0+PgplbmRvYmoKeHJlZgowIDQKMDAwMDAwMDAwMCA2NTUzNSBmIAowMDAwMDAwMDA5IDAwMDAwIG4gCjAwMDAwMDAwNTggMDAwMDAgbiAKMDAwMDAwMDExNSAwMDAwMCBuIAp0cmFpbGVyCjw8L1NpemUgNC9Sb290IDEgMCBSPj4Kc3RhcnR4cmVmCjE5NgolJUVPRgo=', true);
        if ($content === false) {
            throw new \RuntimeException('PDF demo tidak dapat dibuat.');
        }

        foreach ($documentPaths as $path) {
            $directory = dirname($path);
            if (! $disk->directoryExists($directory) && ! $disk->makeDirectory($directory)) {
                throw new \RuntimeException("Folder pendaftaran demo gagal dibuat: {$directory}");
            }
            if (! $disk->put($path, $content)) {
                throw new \RuntimeException("Dokumen demo gagal diunggah: {$path}");
            }
        }
    }

    private function clearExistingDemo(): void
    {
        $disk = Storage::disk('google');
        foreach (self::PROGRAM_NAMES as $programName) {
            if ($disk->directoryExists($programName) && ! $disk->deleteDirectory($programName)) {
                throw new \RuntimeException("Folder demo lama gagal dihapus: {$programName}");
            }
        }

        DB::transaction(function () {
            InkubisProgram::query()->whereIn('nama_program', self::PROGRAM_NAMES)->delete();
            User::query()->where('email', 'like', '%@'.self::EMAIL_DOMAIN)->delete();
        });
    }
}
