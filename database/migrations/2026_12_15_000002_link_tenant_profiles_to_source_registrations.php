<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inkubis_tenants', function (Blueprint $table) {
            $table->foreignId('source_registration_id')
                ->nullable()
                ->unique()
                ->after('user_id')
                ->constrained('form_pendaftarans')
                ->nullOnDelete();
        });

        DB::table('inkubis_tenants')->orderBy('id')->each(function (object $tenant) {
            $registration = DB::table('form_pendaftarans')
                ->where('user_id', $tenant->user_id)
                ->where('inkubis_program_id', $tenant->inkubis_program_id)
                ->where('status', 'accepted')
                ->orderByDesc('accepted_at')
                ->orderByDesc('id')
                ->first();

            if (! $registration) {
                return;
            }

            $updates = ['source_registration_id' => $registration->id];
            if (! filled($tenant->brand_name ?? null)) {
                $updates['brand_name'] = $registration->nama_tenant;
            }
            if (! filled($tenant->email ?? null) && filled($registration->email ?? null)) {
                $updates['email'] = $registration->email;
            }
            if (! filled($tenant->phone ?? null) && filled($registration->no_hp ?? null)) {
                $updates['phone'] = $registration->no_hp;
            }

            DB::table('inkubis_tenants')->where('id', $tenant->id)->update($updates);
        });
    }

    public function down(): void
    {
        Schema::table('inkubis_tenants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('source_registration_id');
        });
    }
};
