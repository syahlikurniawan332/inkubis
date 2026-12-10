<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LearningClassical;
use App\Models\LearningAssessmentSetting;
use App\Models\LearningMaterial;
use App\Models\LearningQuestionBank;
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
    private const MANAGED_STAGE_SLUG = 'inkubasi';

    public function index(): Response
    {
        return $this->renderIndex('materials');
    }

    public function questionBanks(): Response
    {
        return $this->renderIndex('question-banks');
    }

    public function assessmentSettings(): Response
    {
        return $this->renderIndex('assessment-settings');
    }

    private function renderIndex(string $activeTab): Response
    {
        $stages = LearningStage::query()
            ->where('slug', self::MANAGED_STAGE_SLUG)
            ->with(['classicals' => fn ($query) => $query
                ->whereBetween('sort_order', [1, 3])
                ->with('materials.submaterials.lessons')])
            ->orderBy('sort_order')
            ->get();

        return Inertia::render('Admin/KelolaMateri', [
            'activeTab' => $activeTab,
            'stages' => $stages,
            'questionBanks' => LearningQuestionBank::query()
                ->whereHas('classical.stage', fn ($query) => $query->where('slug', self::MANAGED_STAGE_SLUG))
                ->with(['classical:id,name,sort_order', 'material:id,title,sort_order', 'questions'])
                ->orderBy('learning_classical_id')
                ->orderBy('name')
                ->get(),
            'assessmentSettings' => LearningAssessmentSetting::query()
                ->whereHas('classical.stage', fn ($query) => $query->where('slug', self::MANAGED_STAGE_SLUG))
                ->get()
                ->keyBy('learning_material_id'),
        ]);
    }

    public function storeMaterial(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'learning_classical_id' => ['required', Rule::exists('learning_classicals', 'id')],
            'title' => ['required', 'string', 'max:180'],
        ]);

        DB::transaction(function () use ($data) {
            $classical = LearningClassical::query()->lockForUpdate()->findOrFail($data['learning_classical_id']);
            $this->assertManagedClassical($classical);
            $classical->materials()->create([
                'title' => $data['title'],
                'description' => null,
                'sort_order' => $classical->materials()->max('sort_order') + 1,
                'is_published' => false,
            ]);
        });

        return back()->with('success', 'Materi berhasil ditambahkan. Silakan tambahkan sub-bab dan videonya.');
    }

    public function updateMaterial(Request $request, LearningMaterial $material): RedirectResponse
    {
        $this->assertManagedMaterial($material);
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
            $newClassical = LearningClassical::query()->lockForUpdate()->findOrFail($newClassicalId);
            $this->assertManagedClassical($newClassical);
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
            $material->questionBanks()->update([
                'learning_classical_id' => $newClassicalId,
                'name' => $data['title'],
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
        $this->assertManagedMaterial($material);
        DB::transaction(function () use ($material) {
            $classicalId = $material->learning_classical_id;
            $material->delete();
            $this->resequenceMaterials($classicalId);
        });

        return back()->with('success', 'Materi berhasil dihapus.');
    }

    public function moveMaterial(Request $request, LearningMaterial $material): RedirectResponse
    {
        $this->assertManagedMaterial($material);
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
            'drive_url' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->validateOptionalDriveUrl($data['drive_url'] ?? null);

        DB::transaction(function () use ($data) {
            $material = LearningMaterial::query()->lockForUpdate()->findOrFail($data['learning_material_id']);
            $this->assertManagedMaterial($material);
            $publish = filled($data['drive_url'] ?? null);
            $submaterial = $material->submaterials()->create([
                'title' => $data['title'],
                'description' => null,
                'sort_order' => $material->submaterials()->max('sort_order') + 1,
                'is_published' => $publish,
            ]);
            if ($publish) {
                $submaterial->lessons()->create([
                    'learning_material_id' => $material->id,
                    'title' => $data['title'],
                    'description' => null,
                    'drive_url' => $this->normalizeDriveUrl($data['drive_url']),
                    'sort_order' => 1,
                ]);
                if (! $material->is_published) {
                    $material->update(['is_published' => true]);
                }
            }
        });

        return back()->with('success', filled($data['drive_url'] ?? null) ? 'Sub-bab berhasil ditambahkan.' : 'Submateri berhasil ditambahkan sebagai draf.');
    }

    public function updateSubmaterial(Request $request, LearningSubmaterial $submaterial): RedirectResponse
    {
        $this->assertManagedSubmaterial($submaterial);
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
            $newMaterial = LearningMaterial::query()->lockForUpdate()->findOrFail($newMaterialId);
            $this->assertManagedMaterial($newMaterial);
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
        $this->assertManagedSubmaterial($item);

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
        $this->assertManagedSubmaterial($submaterial);
        $direction = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]])['direction'];
        DB::transaction(function () use ($submaterial, $direction) {
            $items = LearningSubmaterial::query()->where('learning_material_id', $submaterial->learning_material_id)
                ->orderBy('sort_order')->orderBy('id')->lockForUpdate()->get();
            $this->swapDirection($items, $submaterial->id, $direction);
        });

        return back()->with('success', 'Urutan submateri berhasil diperbarui.');
    }

    private function assertManagedStage(?LearningStage $stage): void
    {
        abort_unless($stage?->slug === self::MANAGED_STAGE_SLUG, 404);
    }

    private function assertManagedClassical(LearningClassical $classical): void
    {
        $classical->loadMissing('stage');
        $this->assertManagedStage($classical->stage);
        abort_unless(in_array((int) $classical->sort_order, [1, 2, 3], true), 404);
    }

    private function assertManagedMaterial(LearningMaterial $material): void
    {
        $material->loadMissing('classical.stage');
        $this->assertManagedStage($material->classical?->stage);
    }

    private function assertManagedSubmaterial(LearningSubmaterial $submaterial): void
    {
        $submaterial->loadMissing('material.classical.stage');
        $this->assertManagedStage($submaterial->material?->classical?->stage);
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

    private function validateOptionalDriveUrl(?string $url): void
    {
        if (filled($url) && ! $this->isDriveUrl($url)) {
            throw ValidationException::withMessages([
                'drive_url' => 'Gunakan link satu file video dari drive.google.com, bukan link folder.',
            ]);
        }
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
