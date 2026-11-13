<?php

namespace App\Console\Commands;

use App\Models\InkubisProgram;
use App\Support\DriveDirectory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SyncInkubisDriveStructure extends Command
{
    protected $signature = 'inkubis:sync-drive-structure';

    protected $description = 'Membuat struktur folder Google Drive program, data tenant, materi, dan laporan tanpa memindahkan berkas lama';

    public function handle(): int
    {
        try {
            $disk = Storage::disk('google');
            $created = 0;
            foreach (InkubisProgram::with('tenants')->get() as $program) {
                foreach ([$program->nama_program, ...DriveDirectory::structure($program)] as $directory) {
                    if (! $disk->directoryExists($directory)) {
                        $disk->makeDirectory($directory);
                        $created++;
                    }
                }
                foreach ($program->tenants as $tenant) {
                    foreach ([DriveDirectory::tenantData($program, $tenant), DriveDirectory::tenantReportRoot($program, $tenant)] as $directory) {
                        if (! $disk->directoryExists($directory)) {
                            $disk->makeDirectory($directory);
                            $created++;
                        }
                    }
                }
            }
            $this->info("Struktur Drive siap. {$created} folder baru dibuat; berkas lama tidak dipindahkan.");

            return self::SUCCESS;
        } catch (Throwable $e) {
            report($e);
            $this->error('Struktur Drive belum tersinkron. Periksa kredensial dan akses folder Google Drive.');

            return self::FAILURE;
        }
    }
}
