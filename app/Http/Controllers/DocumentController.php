<?php

namespace App\Http\Controllers;

use App\Models\InkubisDocument;
use App\Models\InkubisProgram;
use App\Models\InkubisTenant;
use App\Support\DriveDirectory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class DocumentController extends Controller
{
    public static function listing(Request $request, int $programId, ?int $tenantId = null, ?int $stageId = null)
    {
        return InkubisDocument::visibleTo($request->user())->where('inkubis_program_id', $programId)
            ->when($tenantId, fn ($q) => $q->where(function ($q) use ($tenantId) {
                $tenant = InkubisTenant::findOrFail($tenantId);
                $q->where('user_id', $tenant->user_id)
                    ->orWhereHas('accessibleTenants', fn ($q) => $q->where('inkubis_tenants.id', $tenantId));
            }))
            ->when($stageId, fn ($q) => $q->where('tahapan_inkubasi_id', $stageId))
            ->with(['stage', 'uploader:id,name', 'accessibleTenants:id,nama_tenant'])->latest()->get()
            ->map(fn ($doc) => [
                'id' => $doc->id, 'title' => $doc->title,
                'phase' => $doc->stage?->tahapan_inkubasi ?? '-',
                'uploader' => $doc->uploader?->name ?? '-',
                'recipients' => $doc->accessibleTenants->pluck('nama_tenant'),
                'visibility' => $doc->visibility,
                'date' => $doc->created_at->format('d-m-Y H:i'),
                'size' => round($doc->file_size / 1024, 1).' KB',
                'validated' => $doc->validated_at !== null,
                'canDelete' => Gate::forUser($request->user())->allows('delete', $doc),
                'canValidate' => $doc->validated_at === null && Gate::forUser($request->user())->allows('validate', $doc),
                'canPreview' => in_array($doc->mime_type, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp']),
                'mime' => $doc->mime_type,
                'name' => $doc->original_name ?? basename($doc->path_dokumen),
            ]);
    }

    public function store(Request $request)
    {
        $manager = in_array($request->user()->role, ['admin', 'super_admin', 'staff']);
        abort_unless($manager || $request->user()->role === 'tenant', 403);
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'program_id' => 'required|exists:inkubis_programs,id',
            'stage_id' => 'required|exists:inkubis_stages,id',
            'visibility' => ['required', Rule::in($manager ? ['Tenant', 'Inkubis_Tim', 'Public'] : ['Tenant'])],
            'tenant_ids' => 'nullable|array|max:200',
            'tenant_ids.*' => ['integer', 'distinct', Rule::exists('inkubis_tenants', 'id')->where('inkubis_program_id', $request->input('program_id'))],
            'file' => 'required|file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,webp|max:10240',
        ]);
        $tenant = $request->user()->tenant;
        if ($request->user()->role === 'staff') {
            abort_unless($request->user()->staffPrograms()->whereKey($data['program_id'])->exists(), 403);
        } elseif (! $manager) {
            abort_unless($tenant && $tenant->inkubis_program_id === (int) $data['program_id'], 403);
            $data['tenant_ids'] = [$tenant->id];
        } elseif ($data['visibility'] === 'Tenant' && empty($data['tenant_ids'])) {
            throw ValidationException::withMessages(['tenant_ids' => 'Pilih tenant penerima dokumen.']);
        }
        $path = null;
        try {
            DB::transaction(function () use ($request, $data, $tenant, &$path) {
                $program = InkubisProgram::lockForUpdate()->findOrFail($data['program_id']);
                $file = $request->file('file');
                $directory = $request->user()->role === 'tenant'
                    ? DriveDirectory::tenantData($program, $tenant)
                    : ($data['visibility'] === 'Inkubis_Tim' ? DriveDirectory::internal($program) : DriveDirectory::material($program));
                $path = $directory.'/'.$file->hashName();
                $disk = Storage::disk('google');
                if (! $disk->directoryExists($directory)) {
                    $disk->makeDirectory($directory);
                }
                if (! $disk->put($path, file_get_contents($file->getRealPath()))) {
                    throw new \RuntimeException('Unggah dokumen gagal.');
                }
                $doc = new InkubisDocument;
                $doc->inkubis_program_id = $program->id;
                $doc->user_id = $request->user()->id;
                $doc->tahapan_inkubasi_id = $data['stage_id'];
                $doc->title = $data['title'];
                $doc->visibility = $data['visibility'];
                $doc->path_dokumen = $path;
                $doc->original_name = $file->getClientOriginalName();
                $doc->mime_type = $file->getMimeType();
                $doc->file_size = $file->getSize();
                $doc->save();
                if ($data['visibility'] === 'Tenant') {
                    $doc->accessibleTenants()->sync($data['tenant_ids']);
                }
            });
        } catch (Throwable $e) {
            report($e);
            if ($path) {
                try {
                    if (! Storage::disk('google')->delete($path)) {
                        report(new \RuntimeException('Unggahan baru belum dapat dibersihkan: '.$path));
                    }
                } catch (Throwable $cleanup) {
                    report($cleanup);
                }
            }
            throw ValidationException::withMessages(['storage' => 'Dokumen belum tersimpan. Periksa koneksi Google Drive lalu coba lagi.']);
        }

        return back()->with('success', 'Dokumen berhasil diunggah.');
    }

    public function file(Request $request, InkubisDocument $document)
    {
        Gate::authorize('view', $document);
        $preview = $request->boolean('preview') && in_array($document->mime_type, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp']);
        try {
            $content = Storage::disk('google')->get($document->path_dokumen);
            if ($content === null) {
                throw new \RuntimeException('Berkas tidak tersedia.');
            }
            $name = 'dokumen-'.$document->id.'.'.pathinfo($document->path_dokumen, PATHINFO_EXTENSION);

            return response($content)->header('Content-Type', $preview ? $document->mime_type : 'application/octet-stream')
                ->header('Content-Disposition', ($preview ? 'inline' : 'attachment').'; filename="'.$name.'"')
                ->header('X-Content-Type-Options', 'nosniff')->header('Cache-Control', 'private, no-store');
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'Dokumen belum dapat dibuka. Periksa koneksi Google Drive lalu coba lagi.'], 503);
        }
    }

    public function validateDocument(Request $request, InkubisDocument $document)
    {
        Gate::authorize('validate', $document);
        DB::transaction(function () use ($request, $document) {
            $doc = InkubisDocument::lockForUpdate()->findOrFail($document->id);
            if (! $doc->validated_at) {
                $doc->validated_at = now();
                $doc->validated_by = $request->user()->id;
                $doc->save();
            }
        });

        return back()->with('success', 'Dokumen sudah divalidasi.');
    }

    public function destroy(InkubisDocument $document)
    {
        Gate::authorize('delete', $document);
        $content = null;
        $removed = false;
        try {
            DB::transaction(function () use ($document, &$content, &$removed) {
                $doc = InkubisDocument::lockForUpdate()->findOrFail($document->id);
                Gate::authorize('delete', $doc);
                $disk = Storage::disk('google');
                $content = $disk->get($doc->path_dokumen);
                if ($content === null || ! $disk->delete($doc->path_dokumen)) {
                    throw new \RuntimeException('Penghapusan berkas gagal.');
                }
                $removed = true;
                $doc->delete();
            });
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);
            if ($removed) {
                try {
                    if (! Storage::disk('google')->put($document->path_dokumen, $content)) {
                        report(new \RuntimeException('Pemulihan berkas gagal: '.$document->path_dokumen));
                    }
                } catch (Throwable $restore) {
                    report($restore);
                }
            }
            throw ValidationException::withMessages(['storage' => 'Dokumen belum berhasil dihapus. Periksa penyimpanan lalu muat ulang daftar.']);
        }

        return back()->with('success', 'Dokumen berhasil dihapus.');
    }
}
