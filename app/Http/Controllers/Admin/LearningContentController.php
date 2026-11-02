<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LearningClassical;
use App\Models\LearningMaterial;
use App\Models\LearningStage;
use App\Models\LearningSubmaterial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LearningContentController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/KelolaMateri', [
            'stages' => LearningStage::query()
                ->with(['classicals.materials.submaterials.lessons'])
                ->orderBy('sort_order')
                ->get(),
        ]);
    }

    public function storeClassical(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'learning_stage_id' => ['required', Rule::exists('learning_stages', 'id')],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($data) {
            $stage = LearningStage::query()->lockForUpdate()->findOrFail($data['learning_stage_id']);
            $stage->classicals()->create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'sort_order' => $stage->classicals()->max('sort_order') + 1,
            ]);
        });

        return back()->with('success', 'Klasikal berhasil ditambahkan.');
    }

    public function updateClassical(Request $request, LearningClassical $classical): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
        $classical->update($data);

        return back()->with('success', 'Klasikal berhasil diperbarui.');
    }

    public function destroyClassical(LearningClassical $classical): RedirectResponse
    {
        DB::transaction(function () use ($classical) {
            $stageId = $classical->learning_stage_id;
            $classical->delete();
            $this->resequenceClassicals($stageId);
        });

        return back()->with('success', 'Klasikal dan seluruh isinya berhasil dihapus.');
    }

    public function moveClassical(Request $request, LearningClassical $classical): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]])['direction'];
        DB::transaction(function () use ($classical, $direction) {
            $items = LearningClassical::query()->where('learning_stage_id', $classical->learning_stage_id)
                ->orderBy('sort_order')->orderBy('id')->lockForUpdate()->get();
            $this->swapDirection($items, $classical->id, $direction);
        });

        return back()->with('success', 'Urutan klasikal berhasil diperbarui.');
    }

    public function storeMaterial(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'learning_classical_id' => ['required', Rule::exists('learning_classicals', 'id')],
            'title' => ['required', 'string', 'max:180'],
        ]);
        DB::transaction(function () use ($data) {
            $classical = LearningClassical::query()->lockForUpdate()->findOrFail($data['learning_classical_id']);
            $classical->materials()->create([
                'title' => $data['title'],
                'description' => null,
                'sort_order' => $classical->materials()->max('sort_order') + 1,
                'is_published' => false,
            ]);
        });

        return back()->with('success', 'Materi berhasil ditambahkan sebagai draf.');
    }

    public function updateMaterial(Request $request, LearningMaterial $material): RedirectResponse
    {
        $data = $request->validate([
            'learning_classical_id' => ['required', Rule::exists('learning_classicals', 'id')],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_published' => ['required', 'boolean'],
        ]);

        if ($data['is_published'] && ! $material->submaterials()
            ->where('is_published', true)
            ->whereHas('lessons', fn ($query) => $query->whereNotNull('drive_url')->where('drive_url', '!=', ''))
            ->exists()) {
            throw ValidationException::withMessages([
                'is_published' => 'Terbitkan minimal satu submateri yang memiliki video Google Drive.',
            ]);
        }

        DB::transaction(function () use ($data, $material) {
            $oldClassicalId = $material->learning_classical_id;
            $newClassicalId = (int) $data['learning_classical_id'];
            $sortOrder = $oldClassicalId === $newClassicalId
                ? $material->sort_order
                : LearningMaterial::query()->where('learning_classical_id', $newClassicalId)->max('sort_order') + 1;

            $material->update([
                'learning_classical_id' => $newClassicalId,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'is_published' => $data['is_published'],
                'sort_order' => $sortOrder,
            ]);

            if ($oldClassicalId !== $newClassicalId) {
                $this->resequenceMaterials($oldClassicalId);
                $this->resequenceMaterials($newClassicalId);
            }
        });

        return back()->with('success', $data['is_published'] ? 'Materi berhasil diterbitkan.' : 'Draf materi berhasil disimpan.');
    }

    public function destroyMaterial(LearningMaterial $material): RedirectResponse
    {
        DB::transaction(function () use ($material) {
            $classicalId = $material->learning_classical_id;
            $material->delete();
            $this->resequenceMaterials($classicalId);
        });

        return back()->with('success', 'Materi berhasil dihapus.');
    }

    public function moveMaterial(Request $request, LearningMaterial $material): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]])['direction'];
        DB::transaction(function () use ($material, $direction) {
            $items = LearningMaterial::query()->where('learning_classical_id', $material->learning_classical_id)
                ->orderBy('sort_order')->orderBy('id')->lockForUpdate()->get();
            $this->swapDirection($items, $material->id, $direction);
        });

        return back()->with('success', 'Urutan materi berhasil diperbarui.');
    }

    public function storeSubmaterial(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'learning_material_id' => ['required', Rule::exists('learning_materials', 'id')],
            'title' => ['required', 'string', 'max:180'],
        ]);
        DB::transaction(function () use ($data) {
            $material = LearningMaterial::query()->lockForUpdate()->findOrFail($data['learning_material_id']);
            $material->submaterials()->create([
                'title' => $data['title'],
                'description' => null,
                'sort_order' => $material->submaterials()->max('sort_order') + 1,
                'is_published' => false,
            ]);
        });

        return back()->with('success', 'Submateri berhasil ditambahkan sebagai draf.');
    }

    public function updateSubmaterial(Request $request, LearningSubmaterial $submaterial): RedirectResponse
    {
        $data = $request->validate([
            'learning_material_id' => ['required', Rule::exists('learning_materials', 'id')],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_published' => ['required', 'boolean'],
            'lessons' => ['present', 'array', 'max:50'],
            'lessons.*.id' => ['nullable', 'integer', Rule::exists('learning_lessons', 'id')->where('learning_submaterial_id', $submaterial->id)],
            'lessons.*.title' => ['nullable', 'string', 'max:180', 'required_with:lessons.*.drive_url'],
            'lessons.*.drive_url' => ['nullable', 'string', 'max:2000'],
        ]);

        foreach ($data['lessons'] as $index => $lesson) {
            if (filled($lesson['drive_url'] ?? null) && ! $this->isDriveUrl($lesson['drive_url'])) {
                throw ValidationException::withMessages(["lessons.$index.drive_url" => 'Gunakan link file dari drive.google.com.']);
            }
        }

        $lessons = collect($data['lessons'])
            ->filter(fn ($lesson) => filled($lesson['title'] ?? null) || filled($lesson['drive_url'] ?? null))
            ->values();

        if ($data['is_published'] && $lessons->filter(fn ($lesson) => filled($lesson['title'] ?? null)
            && filled($lesson['drive_url'] ?? null)
            && $this->isDriveUrl($lesson['drive_url']))->isEmpty()) {
            throw ValidationException::withMessages([
                'is_published' => 'Submateri terbit harus memiliki minimal satu video dengan link Google Drive yang valid.',
            ]);
        }

        DB::transaction(function () use ($data, $lessons, $submaterial) {
            $oldMaterialId = $submaterial->learning_material_id;
            $newMaterialId = (int) $data['learning_material_id'];
            $sortOrder = $oldMaterialId === $newMaterialId
                ? $submaterial->sort_order
                : LearningSubmaterial::query()->where('learning_material_id', $newMaterialId)->max('sort_order') + 1;

            $submaterial->update([
                'learning_material_id' => $newMaterialId,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'is_published' => $data['is_published'],
                'sort_order' => $sortOrder,
            ]);

            $existingIds = $submaterial->lessons()->pluck('id');
            $keptIds = collect();
            foreach ($lessons as $index => $lessonData) {
                $lesson = filled($lessonData['id'] ?? null)
                    ? $submaterial->lessons()->whereKey($lessonData['id'])->firstOrFail()
                    : $submaterial->lessons()->make();
                $lesson->fill([
                    'learning_material_id' => $newMaterialId,
                    'title' => $lessonData['title'],
                    'description' => null,
                    'drive_url' => filled($lessonData['drive_url'] ?? null) ? $this->normalizeDriveUrl($lessonData['drive_url']) : null,
                    'sort_order' => $index + 1,
                ]);
                $lesson->save();
                $keptIds->push($lesson->id);
            }
            $submaterial->lessons()->whereIn('id', $existingIds->diff($keptIds))->delete();

            if ($oldMaterialId !== $newMaterialId) {
                $this->resequenceSubmaterials($oldMaterialId);
                $this->resequenceSubmaterials($newMaterialId);
            }
        });

        return back()->with('success', $data['is_published'] ? 'Submateri berhasil diterbitkan.' : 'Draf submateri berhasil disimpan.');
    }

    public function destroySubmaterial(int $submaterial): RedirectResponse
    {
        $item = LearningSubmaterial::query()->find($submaterial);
        if (! $item) {
            return back()->with('success', 'Submateri sudah dihapus.');
        }

        DB::transaction(function () use ($item) {
            $materialId = $item->learning_material_id;
            $item->lessons()->delete();
            $item->delete();
            $this->resequenceSubmaterials($materialId);
        });

        return back()->with('success', 'Submateri berhasil dihapus.');
    }

    public function moveSubmaterial(Request $request, LearningSubmaterial $submaterial): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]])['direction'];
        DB::transaction(function () use ($submaterial, $direction) {
            $items = LearningSubmaterial::query()->where('learning_material_id', $submaterial->learning_material_id)
                ->orderBy('sort_order')->orderBy('id')->lockForUpdate()->get();
            $this->swapDirection($items, $submaterial->id, $direction);
        });

        return back()->with('success', 'Urutan submateri berhasil diperbarui.');
    }

    private function swapDirection($items, int $itemId, string $direction): void
    {
        $index = $items->search(fn ($item) => $item->id === $itemId);
        $otherIndex = $direction === 'up' ? $index - 1 : $index + 1;
        if ($index === false || ! isset($items[$otherIndex])) {
            return;
        }

        $current = $items[$index];
        $other = $items[$otherIndex];
        $currentOrder = $current->sort_order;
        $current->update(['sort_order' => $other->sort_order]);
        $other->update(['sort_order' => $currentOrder]);
    }

    private function resequenceClassicals(int $stageId): void
    {
        LearningClassical::query()->where('learning_stage_id', $stageId)->orderBy('sort_order')->orderBy('id')->get()
            ->each(fn ($item, $index) => $item->update(['sort_order' => $index + 1]));
    }

    private function resequenceMaterials(int $classicalId): void
    {
        LearningMaterial::query()->where('learning_classical_id', $classicalId)->orderBy('sort_order')->orderBy('id')->get()
            ->each(fn ($item, $index) => $item->update(['sort_order' => $index + 1]));
    }

    private function resequenceSubmaterials(int $materialId): void
    {
        LearningSubmaterial::query()->where('learning_material_id', $materialId)->orderBy('sort_order')->orderBy('id')->get()
            ->each(fn ($item, $index) => $item->update(['sort_order' => $index + 1]));
    }

    private function isDriveUrl(string $url): bool
    {
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($url);
        if (($parts['scheme'] ?? '') !== 'https' || strtolower($parts['host'] ?? '') !== 'drive.google.com') {
            return false;
        }

        return preg_match('~/file/d/[^/]+~', $parts['path'] ?? '') === 1
            || filled(Arr::get($this->queryParameters($parts['query'] ?? ''), 'id'));
    }

    private function normalizeDriveUrl(string $url): string
    {
        $parts = parse_url(trim($url));
        if (preg_match('~/file/d/([^/]+)~', $parts['path'] ?? '', $matches)) {
            return 'https://drive.google.com/file/d/'.$matches[1].'/view';
        }

        return 'https://drive.google.com/file/d/'.Arr::get($this->queryParameters($parts['query'] ?? ''), 'id').'/view';
    }

    private function queryParameters(string $query): array
    {
        parse_str($query, $parameters);

        return $parameters;
    }
}
