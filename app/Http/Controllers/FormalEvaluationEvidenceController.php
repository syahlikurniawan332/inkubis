<?php

namespace App\Http\Controllers;

use App\Models\InkubisFormalEvaluation;
use App\Models\InkubisFormalEvaluationEvidence;
use App\Support\DriveDirectory;
use App\Support\FormalEvaluationTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class FormalEvaluationEvidenceController extends Controller
{
    public function store(Request $request, InkubisFormalEvaluation $evaluation)
    {
        $this->authorizeAccess($request, $evaluation, true);
        $sectionKeys = collect(FormalEvaluationTemplate::get($evaluation->template_key)['sections'])->pluck('key')->all();
        $data = $request->validate([
            'section_key' => ['required', Rule::in($sectionKeys)],
            'label' => ['nullable', 'string', 'max:255'],
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,webp', 'max:10240'],
        ]);
        $evaluation->load(['tenant', 'program']);
        $file = $data['file'];
        $directory = DriveDirectory::tenantEvaluation($evaluation->program, $evaluation->tenant, $evaluation->id, $data['section_key']);
        $path = $directory.'/'.$file->hashName();

        try {
            $disk = Storage::disk('google');
            if (! $disk->directoryExists($directory)) {
                $disk->makeDirectory($directory);
            }
            if (! $disk->put($path, file_get_contents($file->getRealPath()))) {
                throw new \RuntimeException('Unggah bukti gagal.');
            }
            $evaluation->evidences()->create([
                'section_key' => $data['section_key'],
                'label' => $data['label'] ?? null,
                'uploaded_by' => $request->user()->id,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
            ]);
        } catch (Throwable $e) {
            report($e);
            try {
                Storage::disk('google')->delete($path);
            } catch (Throwable $cleanup) {
                report($cleanup);
            }
            throw ValidationException::withMessages(['file' => 'Bukti belum tersimpan. Periksa koneksi Google Drive lalu coba lagi.']);
        }

        return back()->with('success', 'Bukti evaluasi berhasil disimpan.');
    }

    public function file(Request $request, InkubisFormalEvaluationEvidence $evidence)
    {
        $evaluation = $evidence->evaluation()->with('tenant')->firstOrFail();
        $this->authorizeAccess($request, $evaluation);

        try {
            $content = Storage::disk('google')->get($evidence->path);
            if ($content === null) {
                throw new \RuntimeException('Berkas tidak ditemukan.');
            }
            $preview = $request->boolean('preview') && in_array($evidence->mime_type, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true);

            return response($content)
                ->header('Content-Type', $preview ? $evidence->mime_type : 'application/octet-stream')
                ->header('Content-Disposition', ($preview ? 'inline' : 'attachment').'; filename="'.str_replace('"', '', $evidence->original_name).'"')
                ->header('X-Content-Type-Options', 'nosniff')
                ->header('Cache-Control', 'private, no-store');
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'Bukti belum dapat dibuka.'], 503);
        }
    }

    public function destroy(Request $request, InkubisFormalEvaluationEvidence $evidence)
    {
        $evaluation = $evidence->evaluation;
        $this->authorizeAccess($request, $evaluation, true);

        try {
            if (! Storage::disk('google')->delete($evidence->path)) {
                throw new \RuntimeException('Penghapusan Drive gagal.');
            }
            $evidence->delete();
        } catch (Throwable $e) {
            report($e);
            throw ValidationException::withMessages(['file' => 'Bukti belum berhasil dihapus.']);
        }

        return back()->with('success', 'Bukti evaluasi dihapus.');
    }

    private function authorizeAccess(Request $request, InkubisFormalEvaluation $evaluation, bool $editing = false): void
    {
        $user = $request->user();
        $isAdmin = $user->role === 'super_admin';
        $isOwner = $user->role === 'tenant' && $evaluation->tenant()->where('user_id', $user->id)->exists();
        abort_unless($isAdmin || $isOwner, 403);

        if ($editing) {
            abort_if($evaluation->status === 'finalized', 422, 'Evaluasi final tidak dapat diubah.');
            abort_if($isOwner && ! in_array($evaluation->status, ['draft', 'revision'], true), 422, 'Evaluasi yang sudah diajukan tidak dapat diubah.');
        }
    }
}
