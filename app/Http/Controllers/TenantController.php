<?php

namespace App\Http\Controllers;

use App\Models\InkubisStage;
use App\Models\InkubisTenant;
use App\Models\LearningMaterial;
use App\Support\TenantProfileCompleteness;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class TenantController extends Controller
{
    private function profileData(Request $request): array
    {
        $tenant = $request->user()->tenant()->with(['stage', 'inkubis.stage', 'sourceRegistration'])->first();
        $sourceRegistration = $tenant?->sourceRegistration;
        $participantStage = $tenant?->stage?->tahapan_inkubasi
            ?? $tenant?->inkubis?->stage?->tahapan_inkubasi
            ?? '-';

        return [
            'tenant' => $tenant,
            'selectionSnapshot' => $sourceRegistration ? [
                'registrationId' => $sourceRegistration->id,
                'businessName' => $sourceRegistration->nama_tenant,
                'productType' => $sourceRegistration->jenis_produk,
                'description' => $sourceRegistration->deskripsi,
                'email' => $sourceRegistration->email,
                'phone' => $sourceRegistration->no_hp,
                'submittedAt' => $sourceRegistration->submitted_at?->format('d-m-Y H:i'),
                'acceptedAt' => $sourceRegistration->accepted_at?->format('d-m-Y H:i'),
            ] : null,
            'tenantProfile' => [
                'name' => $request->user()->name,
                'businessName' => $tenant?->nama_tenant ?? 'Belum terhubung ke program',
                'productType' => $tenant?->jenis_produk ?? '-',
                'cluster' => $tenant?->jenis_produk ?? '-',
                'description' => $tenant?->deskripsi ?? '',
                'joinDate' => $tenant?->created_at?->format('d-m-Y') ?? '-',
                'phase' => $participantStage,
                'status' => $participantStage,
                'phone' => $tenant?->phone ?? '', 'email' => $tenant?->email ?? '',
                'address' => $tenant?->address ?? '', 'socialMedia' => $tenant?->social_media ?? [],
                'brandName' => $tenant?->brand_name ?? $tenant?->nama_tenant ?? '',
                'businessStartedYear' => $tenant?->business_started_year,
                'legalForm' => $tenant?->legal_form ?? '',
                'legalStatus' => $tenant?->legal_status ?? '',
                'nib' => $tenant?->nib ?? '',
                'taxId' => $tenant?->tax_id ?? '',
                'certifications' => $tenant?->certifications ?? [],
                'productName' => $tenant?->product_name ?? '',
                'productMarketStatus' => $tenant?->product_market_status ?? '',
                'productionCapacityValue' => $tenant?->production_capacity_value,
                'productionCapacityUnit' => $tenant?->production_capacity_unit ?? '',
                'technologyUsed' => $tenant?->technology_used ?? '',
                'competitiveAdvantage' => $tenant?->competitive_advantage ?? '',
                'targetMarket' => $tenant?->target_market ?? '',
                'marketingChannels' => $tenant?->marketing_channels ?? [],
                'monthlyRevenueRange' => $tenant?->monthly_revenue_range ?? '',
                'employeeCount' => $tenant?->employee_count,
                'city' => $tenant?->city ?? '',
                'cityCode' => $tenant?->city_code ?? '',
                'province' => $tenant?->province ?? '',
                'provinceCode' => $tenant?->province_code ?? '',
                'district' => $tenant?->district ?? '',
                'districtCode' => $tenant?->district_code ?? '',
                'postalCode' => $tenant?->postal_code ?? '',
                'businessGoals' => $tenant?->business_goals ?? '',
                'incubationNeeds' => $tenant?->incubation_needs ?? [],
                'logo' => $tenant?->logo_path ? route('tenant.media', [$tenant->id, 'logo']) : null,
                'productPhotos' => collect($tenant?->product_photos ?? [])->map(fn ($p) => [
                    'id' => $p['id'], 'description' => $p['description'], 'url' => route('tenant.media', [$tenant->id, $p['id']]),
                ])->values(),
            ],
            'profileCompleteness' => TenantProfileCompleteness::calculate($tenant),
            'profileOptions' => TenantProfileCompleteness::options(),
        ];
    }

    public function profile(Request $request)
    {
        return inertia('Tenant/Profile', $this->profileData($request));
    }

    public function regionOptions(Request $request, string $level)
    {
        $settings = [
            'provinces' => ['path' => 'regions/provinces', 'parent' => null, 'code' => 'kode_prov', 'name' => 'nama_provinsi'],
            'regencies' => ['path' => 'regions/regencies', 'parent' => 'province_code', 'pattern' => '/^[0-9]{2}$/', 'code' => 'kode_kab', 'name' => 'nama_kabupaten'],
            'districts' => ['path' => 'regions/districts', 'parent' => 'regency_code', 'pattern' => '/^[0-9]{4}$/', 'code' => 'kode_kec', 'name' => 'nama_kecamatan'],
            'postal-codes' => ['path' => 'postal-codes', 'parent' => 'district_code', 'pattern' => '/^[0-9]{6}$/', 'code' => 'kode_pos', 'name' => 'kode_pos'],
        ];
        abort_unless(isset($settings[$level]), 404);
        $setting = $settings[$level];
        $parent = $request->query('parent');

        if ($setting['parent'] && (! is_string($parent) || ! preg_match($setting['pattern'], $parent))) {
            throw ValidationException::withMessages(['parent' => 'Kode wilayah induk tidak valid.']);
        }

        try {
            $cacheKey = 'regions:'.$level.':'.($parent ?: 'all');
            $result = Cache::remember($cacheKey, now()->addDays(30), function () use ($setting, $parent) {
                $query = ['limit' => 1000];
                if ($setting['parent']) {
                    $query[$setting['parent']] = $parent;
                }
                $response = Http::acceptJson()
                    ->timeout(6)
                    ->retry(2, 200)
                    ->get(rtrim(config('services.wilayah.url'), '/').'/'.$setting['path'], $query);

                if (! $response->successful()) {
                    throw new \RuntimeException('Layanan wilayah mengembalikan status '.$response->status().'.');
                }

                return $response->json();
            });
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'message' => 'Daftar wilayah sedang tidak tersedia. Alamat tetap dapat diisi manual.',
            ], 503);
        }

        $options = collect($result['data'] ?? [])
            ->map(fn (array $item) => [
                'code' => isset($item[$setting['code']]) ? (string) $item[$setting['code']] : null,
                'name' => $item[$setting['name']] ?? null,
            ])
            ->filter(fn (array $item) => filled($item['code']) && filled($item['name']))
            ->unique('code')
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return response()->json([
            'data' => $options,
            'source' => $result['meta']['source'] ?? 'Wilayah ID',
        ]);
    }

    public function update(Request $request)
    {
        $id = $request->user()->tenant()->firstOrFail()->id;
        $data = $request->validate([
            'description' => 'required|string|max:5000',
            'brandName' => 'nullable|string|max:255',
            'businessStartedYear' => ['nullable', 'integer', 'min:1900', 'max:'.now()->year],
            'phone' => 'sometimes|nullable|string|max:30|regex:/^[+0-9() .-]+$/',
            'email' => 'sometimes|nullable|email|max:255',
            'address' => 'sometimes|nullable|string|max:1000',
            'city' => 'sometimes|nullable|string|max:255',
            'cityCode' => 'sometimes|nullable|string|regex:/^[0-9]{4}$/',
            'province' => 'sometimes|nullable|string|max:255',
            'provinceCode' => 'sometimes|nullable|string|regex:/^[0-9]{2}$/',
            'district' => 'sometimes|nullable|string|max:255',
            'districtCode' => 'sometimes|nullable|string|regex:/^[0-9]{6}$/',
            'postalCode' => 'sometimes|nullable|string|max:10|regex:/^[0-9]{5}$/',
            'legalForm' => ['nullable', Rule::in(TenantProfileCompleteness::options()['legalForms'])],
            'legalStatus' => 'nullable|in:belum,proses,terbit',
            'nib' => ['nullable', 'regex:/^[0-9]{13}$/', Rule::requiredIf(fn () => $request->input('legalStatus') === 'terbit')],
            'taxId' => 'nullable|string|max:32|regex:/^[0-9.\-]+$/',
            'certifications' => 'sometimes|array|max:10',
            'certifications.*' => ['string', 'distinct', Rule::in(collect(TenantProfileCompleteness::options()['certifications'])->pluck('value')->all())],
            'productName' => 'nullable|string|max:255',
            'productMarketStatus' => 'nullable|in:ide,prototipe,uji_pasar,dipasarkan',
            'productionCapacityValue' => 'nullable|numeric|min:0|max:9999999999999.99|required_with:productionCapacityUnit',
            'productionCapacityUnit' => 'nullable|string|max:60|required_with:productionCapacityValue',
            'technologyUsed' => 'nullable|string|max:3000',
            'competitiveAdvantage' => 'nullable|string|max:3000',
            'targetMarket' => 'nullable|string|max:3000',
            'marketingChannels' => 'sometimes|array|max:10',
            'marketingChannels.*' => ['string', 'distinct', Rule::in(collect(TenantProfileCompleteness::options()['marketingChannels'])->pluck('value')->all())],
            'monthlyRevenueRange' => 'nullable|in:belum_ada,di_bawah_5,5_25,25_100,100_500,di_atas_500',
            'employeeCount' => 'nullable|integer|min:0|max:100000',
            'businessGoals' => 'nullable|string|max:5000',
            'incubationNeeds' => 'sometimes|array|max:10',
            'incubationNeeds.*' => ['string', 'distinct', Rule::in(collect(TenantProfileCompleteness::options()['incubationNeeds'])->pluck('value')->all())],
            'socialMedia' => 'sometimes|array|max:10',
            'socialMedia.*.type' => 'required|in:instagram,facebook,tiktok,website,x,linkedin',
            'socialMedia.*.value' => 'required|string|max:255',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
        $newPath = null;
        $oldPath = null;
        try {
            DB::transaction(function () use ($id, $data, $request, &$newPath, &$oldPath) {
                $tenant = InkubisTenant::lockForUpdate()->findOrFail($id);
                $tenant->deskripsi = $data['description'];
                $fields = [
                    'brandName' => 'brand_name',
                    'businessStartedYear' => 'business_started_year',
                    'phone' => 'phone',
                    'email' => 'email',
                    'address' => 'address',
                    'city' => 'city',
                    'cityCode' => 'city_code',
                    'province' => 'province',
                    'provinceCode' => 'province_code',
                    'district' => 'district',
                    'districtCode' => 'district_code',
                    'postalCode' => 'postal_code',
                    'legalForm' => 'legal_form',
                    'legalStatus' => 'legal_status',
                    'nib' => 'nib',
                    'taxId' => 'tax_id',
                    'certifications' => 'certifications',
                    'productName' => 'product_name',
                    'productMarketStatus' => 'product_market_status',
                    'productionCapacityValue' => 'production_capacity_value',
                    'productionCapacityUnit' => 'production_capacity_unit',
                    'technologyUsed' => 'technology_used',
                    'competitiveAdvantage' => 'competitive_advantage',
                    'targetMarket' => 'target_market',
                    'marketingChannels' => 'marketing_channels',
                    'monthlyRevenueRange' => 'monthly_revenue_range',
                    'employeeCount' => 'employee_count',
                    'businessGoals' => 'business_goals',
                    'incubationNeeds' => 'incubation_needs',
                ];
                foreach ($fields as $input => $column) {
                    if (array_key_exists($input, $data)) {
                        $tenant->$column = $data[$input];
                    }
                }
                if (array_key_exists('socialMedia', $data)) {
                    $tenant->social_media = $data['socialMedia'];
                }
                if ($request->hasFile('logo')) {
                    $newPath = $request->file('logo')->store('tenants/'.$tenant->id, 'local');
                    if (! $newPath) {
                        throw new \RuntimeException('Logo gagal disimpan.');
                    }
                    $oldPath = $tenant->logo_path;
                    $tenant->logo_path = $newPath;
                }
                $tenant->save();
            });
        } catch (Throwable $e) {
            report($e);
            if ($newPath) {
                $this->cleanup($newPath);
            }
            throw ValidationException::withMessages(['storage' => 'Profil belum tersimpan. Coba lagi.']);
        }
        if ($oldPath) {
            $this->cleanup($oldPath);
        }

        return redirect()->route('tenant.profile')->with('success', 'Profil usaha berhasil diperbarui.');
    }

    private function cleanup(string $path): void
    {
        try {
            if (! Storage::disk('local')->delete($path)) {
                report(new \RuntimeException('Berkas media tidak dapat dibersihkan: '.$path));
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function addProducts(Request $request)
    {
        $id = $request->user()->tenant()->firstOrFail()->id;
        $data = $request->validate([
            'photos' => 'required|array|min:1|max:10',
            'photos.*.file' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
            'photos.*.description' => 'nullable|string|max:1000',
        ]);
        $paths = [];
        try {
            DB::transaction(function () use ($id, $data, &$paths) {
                $tenant = InkubisTenant::lockForUpdate()->findOrFail($id);
                $photos = $tenant->product_photos ?? [];
                if (count($photos) + count($data['photos']) > 20) {
                    throw ValidationException::withMessages(['photos' => 'Maksimal 20 foto produk per usaha.']);
                }
                foreach ($data['photos'] as $photo) {
                    $path = $photo['file']->store('tenants/'.$id.'/products', 'local');
                    if (! $path) {
                        throw new \RuntimeException('Foto gagal disimpan.');
                    }
                    $paths[] = $path;
                    $photos[] = ['id' => (string) Str::uuid(), 'path' => $path, 'description' => $photo['description'] ?? ''];
                }
                $tenant->product_photos = $photos;
                $tenant->save();
            });
        } catch (Throwable $e) {
            foreach ($paths as $path) {
                $this->cleanup($path);
            }
            if ($e instanceof ValidationException) {
                throw $e;
            }
            report($e);
            throw ValidationException::withMessages(['photos' => 'Foto belum tersimpan. Coba lagi.']);
        }

        return back()->with('success', 'Foto produk berhasil ditambahkan.');
    }

    public function updateProduct(Request $request, string $photo)
    {
        $data = $request->validate(['description' => 'nullable|string|max:1000']);
        DB::transaction(function () use ($request, $photo, $data) {
            $tenant = $request->user()->tenant()->lockForUpdate()->firstOrFail();
            $photos = $tenant->product_photos ?? [];
            $index = collect($photos)->search(fn ($p) => $p['id'] === $photo);
            abort_if($index === false, 404);
            $photos[$index]['description'] = $data['description'] ?? '';
            $tenant->product_photos = $photos;
            $tenant->save();
        });

        return back()->with('success', 'Deskripsi foto berhasil diperbarui.');
    }

    public function deleteProduct(Request $request, string $photo)
    {
        $content = null;
        $path = null;
        $removed = false;
        try {
            DB::transaction(function () use ($request, $photo, &$path, &$content, &$removed) {
                $tenant = $request->user()->tenant()->lockForUpdate()->firstOrFail();
                $photos = collect($tenant->product_photos ?? []);
                $item = $photos->firstWhere('id', $photo);
                abort_unless($item, 404);
                $path = $item['path'];
                $disk = Storage::disk('local');
                $content = $disk->get($path);
                if ($content === null || ! $disk->delete($path)) {
                    throw new \RuntimeException('Foto gagal dihapus.');
                }
                $removed = true;
                $tenant->product_photos = $photos->reject(fn ($p) => $p['id'] === $photo)->values()->all();
                $tenant->save();
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);
            if ($removed) {
                try {
                    if (! Storage::disk('local')->put($path, $content)) {
                        report(new \RuntimeException('Pemulihan foto gagal: '.$path));
                    }
                } catch (Throwable $restore) {
                    report($restore);
                }
            }
            throw ValidationException::withMessages(['photo' => 'Foto belum berhasil dihapus. Muat ulang lalu coba lagi.']);
        }

        return back()->with('success', 'Foto produk berhasil dihapus.');
    }

    public function media(Request $request, InkubisTenant $tenant, string $photo)
    {
        abort_unless($request->user()->role === 'super_admin'
            || ($request->user()->role === 'tenant' && $tenant->user_id === $request->user()->id), 403);
        $path = $photo === 'logo' ? $tenant->logo_path : collect($tenant->product_photos ?? [])->firstWhere('id', $photo)['path'] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function dashboard(Request $request)
    {
        $data = $this->profileData($request);
        $data['stages'] = InkubisStage::all();
        $data['documents'] = $data['tenant'] ? DocumentController::listing($request, $data['tenant']->inkubis_program_id) : [];
        $learningMaterials = LearningMaterial::query()
            ->where('is_published', true)
            ->whereHas('classical.stage', fn ($query) => $query->where('slug', 'inkubasi'))
            ->with('assessmentSetting:id,learning_material_id,is_active')
            ->get();
        $data['learningOverview'] = [
            'materialCount' => $learningMaterials->count(),
            'activeTestCount' => $learningMaterials->filter(fn ($material) => $material->assessmentSetting?->is_active)->count(),
            'inactiveTestCount' => $learningMaterials->reject(fn ($material) => $material->assessmentSetting?->is_active)->count(),
        ];

        return inertia('Tenant/Dashboard', $data);
    }
}
