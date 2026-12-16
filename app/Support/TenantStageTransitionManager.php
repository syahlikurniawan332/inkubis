<?php

namespace App\Support;

use App\Models\InkubisProgram;
use App\Models\InkubisStage;
use App\Models\InkubisTenant;
use App\Models\TenantStageTransition;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TenantStageTransitionManager
{
    public static function schedule(InkubisTenant $tenant, string $effectiveOn, int $adminId, ?string $notes = null): TenantStageTransition
    {
        $transition = DB::transaction(function () use ($tenant, $effectiveOn, $adminId, $notes) {
            $lockedTenant = InkubisTenant::with('stage')->lockForUpdate()->findOrFail($tenant->id);
            if ($lockedTenant->stage?->tahapan_inkubasi !== InkubisProgram::STAGE_INCUBATION) {
                throw ValidationException::withMessages([
                    'tenant' => $lockedTenant->stage?->tahapan_inkubasi === InkubisProgram::STAGE_POST_INCUBATION
                        ? 'Tenant sudah berada pada tahap Pasca-Inkubasi.'
                        : 'Hanya tenant pada Masa-Inkubasi yang dapat dipindahkan ke Pasca-Inkubasi.',
                ]);
            }

            $postStage = InkubisStage::query()
                ->where('tahapan_inkubasi', InkubisProgram::STAGE_POST_INCUBATION)
                ->firstOrFail();

            TenantStageTransition::query()
                ->where('inkubis_tenant_id', $lockedTenant->id)
                ->where('status', 'scheduled')
                ->lockForUpdate()
                ->update([
                    'status' => 'cancelled',
                    'cancelled_by' => $adminId,
                    'cancelled_at' => now(),
                ]);

            $transition = new TenantStageTransition;
            $transition->forceFill([
                'inkubis_tenant_id' => $lockedTenant->id,
                'from_stage_id' => $lockedTenant->tahapan_inkubasi_id,
                'to_stage_id' => $postStage->id,
                'effective_on' => Carbon::parse($effectiveOn)->toDateString(),
                'status' => 'scheduled',
                'notes' => filled($notes) ? trim($notes) : null,
                'decided_by' => $adminId,
                'decided_at' => now(),
            ])->save();

            return $transition;
        });

        self::applyDue($tenant->id);

        return $transition->fresh(['tenant.stage', 'decidedBy']);
    }

    public static function cancel(InkubisTenant $tenant, int $adminId): void
    {
        DB::transaction(function () use ($tenant, $adminId) {
            $transition = TenantStageTransition::query()
                ->where('inkubis_tenant_id', $tenant->id)
                ->where('status', 'scheduled')
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if (! $transition) {
                throw ValidationException::withMessages(['tenant' => 'Tenant tidak memiliki jadwal transisi aktif.']);
            }

            $transition->forceFill([
                'status' => 'cancelled',
                'cancelled_by' => $adminId,
                'cancelled_at' => now(),
            ])->save();
        });
    }

    public static function applyDue(?int $tenantId = null): int
    {
        $transitionIds = TenantStageTransition::query()
            ->where('status', 'scheduled')
            ->whereDate('effective_on', '<=', today())
            ->when($tenantId, fn ($query) => $query->where('inkubis_tenant_id', $tenantId))
            ->orderBy('effective_on')
            ->pluck('id');

        $applied = 0;
        foreach ($transitionIds as $transitionId) {
            $didApply = DB::transaction(function () use ($transitionId) {
                $transition = TenantStageTransition::query()->lockForUpdate()->find($transitionId);
                if (! $transition || $transition->status !== 'scheduled') {
                    return false;
                }

                $tenant = InkubisTenant::query()->lockForUpdate()->find($transition->inkubis_tenant_id);
                if (! $tenant) {
                    return false;
                }

                if ($tenant->tahapan_inkubasi_id !== $transition->from_stage_id) {
                    $transition->forceFill([
                        'status' => $tenant->tahapan_inkubasi_id === $transition->to_stage_id ? 'applied' : 'cancelled',
                        'applied_at' => $tenant->tahapan_inkubasi_id === $transition->to_stage_id ? now() : null,
                        'cancelled_at' => $tenant->tahapan_inkubasi_id === $transition->to_stage_id ? null : now(),
                    ])->save();

                    return false;
                }

                $tenant->forceFill(['tahapan_inkubasi_id' => $transition->to_stage_id])->save();
                $transition->forceFill(['status' => 'applied', 'applied_at' => now()])->save();

                return true;
            });

            if ($didApply) {
                $applied++;
            }
        }

        return $applied;
    }
}
