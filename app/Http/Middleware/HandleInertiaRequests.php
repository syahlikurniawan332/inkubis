<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\TenantStageTransitionManager;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        if ($user?->role === 'tenant') {
            $tenantId = $user->tenant()->value('id');
            if ($tenantId) {
                TenantStageTransitionManager::applyDue($tenantId);
            }
        }

        return [
            ...parent::share($request),
            'flash' => ['success' => fn () => $request->session()->get('success'), 'error' => fn () => $request->session()->get('error')],
            'canGoogleLogin' => (bool) config('services.google.enabled')
                && filled(config('services.google.client_id'))
                && filled(config('services.google.client_secret')),
            'auth' => [
                'user' => $user
                ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                ]
                : null,
                'learningStageSlug' => fn () => $this->learningStageSlug($user),
                'isPostIncubationTenant' => fn () => $this->isPostIncubationTenant($user),
            ],
        ];
    }

    private function learningStageSlug(?User $user): string
    {
        if (! $user || $user->role !== 'tenant') {
            return 'pra-inkubasi';
        }

        $tenant = $user->tenant()
            ->with(['stage', 'inkubis.stage'])
            ->first();
        $participantStage = $tenant?->stage?->tahapan_inkubasi
            ?? $tenant?->inkubis?->stage?->tahapan_inkubasi;

        return match ($participantStage) {
            'Pasca-Inkubasi' => 'pasca-inkubasi',
            default => 'inkubasi',
        };
    }

    private function isPostIncubationTenant(?User $user): bool
    {
        if (! $user || $user->role !== 'tenant') {
            return false;
        }

        $tenant = $user->tenant()->with(['stage', 'inkubis.stage'])->first();
        $participantStage = $tenant?->stage?->tahapan_inkubasi
            ?? $tenant?->inkubis?->stage?->tahapan_inkubasi;

        return $participantStage === 'Pasca-Inkubasi';
    }
}
