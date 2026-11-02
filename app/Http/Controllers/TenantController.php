<?php

namespace App\Http\Controllers;

use App\Models\InkubisStage;
use App\Models\InkubisTenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class TenantController extends Controller
{
    private function profileData(Request $request): array
    {
        $tenant = $request->user()->tenant()->with('inkubis.stage')->first();

        return [
            'tenant' => $tenant,
            'tenantProfile' => [
                'name' => $request->user()->name,
                'businessName' => $tenant?->nama_tenant ?? 'Belum terhubung ke program',
                'productType' => $tenant?->jenis_produk ?? '-',
                'cluster' => $tenant?->jenis_produk ?? '-',
                'description' => $tenant?->deskripsi ?? '',
                'joinDate' => $tenant?->created_at?->format('d-m-Y') ?? '-',
                'phase' => $tenant?->inkubis?->stage?->tahapan_inkubasi ?? '-',
                'status' => $tenant?->inkubis?->stage?->tahapan_inkubasi ?? '-',
                'phone' => $tenant?->phone ?? '', 'email' => $tenant?->email ?? '',
                'address' => $tenant?->address ?? '', 'socialMedia' => $tenant?->social_media ?? [],
                'logo' => $tenant?->logo_path ? route('tenant.media', [$tenant->id, 'logo']) : null,
                'productPhotos' => collect($tenant?->product_photos ?? [])->map(fn ($p) => [
                    'id' => $p['id'], 'description' => $p['description'], 'url' => route('tenant.media', [$tenant->id, $p['id']]),
                ])->values(),
            ],
        ];
    }

    public function profile(Request $request)
    {
        return inertia('Tenant/Profile', $this->profileData($request));
    }

    public function update(Request $request)
    {
        $id = $request->user()->tenant()->firstOrFail()->id;
        $data = $request->validate([
            'description' => 'required|string|max:5000',
            'phone' => 'sometimes|nullable|string|max:30|regex:/^[+0-9() .-]+$/',
            'email' => 'sometimes|nullable|email|max:255',
            'address' => 'sometimes|nullable|string|max:1000',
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
                foreach (['phone', 'email', 'address'] as $field) {
                    if (array_key_exists($field, $data)) {
                        $tenant->$field = $data[$field];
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
        abort_unless(in_array($request->user()->role, ['staff', 'admin', 'super_admin'])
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

        return inertia('Tenant/Dashboard', $data);
    }
}
