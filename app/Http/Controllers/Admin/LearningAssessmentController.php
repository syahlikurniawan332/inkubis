<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LearningAssessmentSetting;
use App\Models\LearningClassical;
use App\Models\LearningMaterial;
use App\Models\LearningQuestion;
use App\Models\LearningQuestionBank;
use App\Support\LearningQuestionWord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LearningAssessmentController extends Controller
{
    private const MANAGED_STAGE_SLUG = 'inkubasi';

    public function storeBank(Request $request): RedirectResponse
    {
        $data = $this->validateBank($request);
        LearningQuestionBank::query()->create($data);

        return to_route('admin.learning.question-banks.index')->with('success', 'Bank soal materi berhasil dibuat.');
    }

    public function updateBank(Request $request, LearningQuestionBank $bank): RedirectResponse
    {
        $this->assertManagedBank($bank);
        $data = $this->validateBank($request, $bank);
        $oldMaterialId = $bank->learning_material_id;
        $bank->update($data);
        $this->deactivateInvalidSetting($oldMaterialId);
        $this->deactivateInvalidSetting($bank->learning_material_id);

        return to_route('admin.learning.question-banks.index')->with('success', 'Bank soal materi berhasil diperbarui.');
    }

    public function destroyBank(LearningQuestionBank $bank): RedirectResponse
    {
        $this->assertManagedBank($bank);
        $materialId = $bank->learning_material_id;
        $bank->delete();
        $this->deactivateInvalidSetting($materialId);

        return to_route('admin.learning.question-banks.index')->with('success', 'Bank soal berhasil dihapus.');
    }

    public function storeQuestion(Request $request, LearningQuestionBank $bank): RedirectResponse
    {
        $this->assertManagedBank($bank);
        $data = $this->validateQuestion($request);
        $bank->questions()->create($data + [
            'explanation' => null,
            'sort_order' => $bank->questions()->max('sort_order') + 1,
        ]);

        return to_route('admin.learning.question-banks.index')->with('success', 'Soal berhasil ditambahkan.');
    }

    public function updateQuestion(Request $request, LearningQuestion $question): RedirectResponse
    {
        $question->loadMissing('bank.material.classical.stage');
        $this->assertManagedBank($question->bank);
        $question->update($this->validateQuestion($request) + ['explanation' => null]);
        $this->deactivateInvalidSetting($question->bank->learning_material_id);

        return to_route('admin.learning.question-banks.index')->with('success', 'Soal berhasil diperbarui.');
    }

    public function destroyQuestion(LearningQuestion $question): RedirectResponse
    {
        $question->loadMissing('bank.material.classical.stage');
        $this->assertManagedBank($question->bank);
        DB::transaction(function () use ($question) {
            $bankId = $question->learning_question_bank_id;
            $materialId = $question->bank->learning_material_id;
            $question->delete();
            LearningQuestion::query()->where('learning_question_bank_id', $bankId)->orderBy('sort_order')->orderBy('id')->get()
                ->each(fn ($item, $index) => $item->update(['sort_order' => $index + 1]));
            $this->deactivateInvalidSetting($materialId);
        });

        return to_route('admin.learning.question-banks.index')->with('success', 'Soal berhasil dihapus.');
    }

    public function template(LearningQuestionWord $word): BinaryFileResponse
    {
        return response()->download(
            $word->makeTemplate(),
            'Template-Bank-Soal-INBIS.docx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']
        )->deleteFileAfterSend(true);
    }

    public function previewImport(Request $request, LearningQuestionBank $bank, LearningQuestionWord $word): JsonResponse
    {
        $this->assertManagedBank($bank);
        $request->validate(['file' => ['required', 'file', 'mimes:docx', 'max:5120']]);

        try {
            $result = $word->parse($request->file('file')->getRealPath());
        } catch (\RuntimeException $exception) {
            throw ValidationException::withMessages(['file' => $exception->getMessage()]);
        }

        return response()->json($result + [
            'summary' => [
                'valid' => count($result['questions']),
                'invalid' => count($result['errors']),
            ],
        ]);
    }

    public function storeImport(Request $request, LearningQuestionBank $bank): RedirectResponse
    {
        $this->assertManagedBank($bank);
        $data = $request->validate([
            'questions' => ['required', 'array', 'min:1', 'max:500'],
            'questions.*.prompt' => ['required', 'string', 'max:5000'],
            'questions.*.option_a' => ['required', 'string', 'max:2000'],
            'questions.*.option_b' => ['required', 'string', 'max:2000'],
            'questions.*.option_c' => ['required', 'string', 'max:2000'],
            'questions.*.option_d' => ['required', 'string', 'max:2000'],
            'questions.*.option_e' => ['required', 'string', 'max:2000'],
            'questions.*.correct_option' => ['required', Rule::in(['A', 'B', 'C', 'D', 'E'])],
        ]);

        DB::transaction(function () use ($bank, $data) {
            $nextOrder = (int) $bank->questions()->max('sort_order') + 1;
            foreach ($data['questions'] as $question) {
                $bank->questions()->create($question + [
                    'explanation' => null,
                    'is_active' => true,
                    'sort_order' => $nextOrder++,
                ]);
            }
        });

        return to_route('admin.learning.question-banks.index')->with('success', count($data['questions']).' soal berhasil diimpor.');
    }

    public function updateSetting(Request $request, LearningMaterial $material): RedirectResponse
    {
        $this->assertManagedMaterial($material);
        $data = $request->validate([
            'pre_question_count' => ['required', 'integer', 'min:1', 'max:100'],
            'post_question_count' => ['required', 'integer', 'min:1', 'max:100'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:240'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:20'],
            'passing_score' => ['required', 'integer', 'min:0', 'max:100'],
            'randomize_questions' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($data['is_active']) {
            $activeQuestions = LearningQuestion::query()
                ->where('is_active', true)
                ->whereHas('bank', fn ($query) => $query
                    ->where('learning_material_id', $material->id));
            $availableCount = $activeQuestions->count();
            $errors = [];
            if ($availableCount < $data['pre_question_count']) {
                $errors['pre_question_count'] = "Soal aktif yang tersedia hanya {$availableCount}.";
            }
            if ($availableCount < $data['post_question_count']) {
                $errors['post_question_count'] = "Soal aktif yang tersedia hanya {$availableCount}.";
            }
            if ($errors) {
                throw ValidationException::withMessages($errors);
            }
        }

        LearningAssessmentSetting::query()->updateOrCreate(
            ['learning_material_id' => $material->id],
            $data + ['learning_classical_id' => $material->learning_classical_id],
        );

        return to_route('admin.learning.assessments.index')->with('success', $data['is_active'] ? 'Tes berhasil diaktifkan untuk tenant.' : 'Tes dinonaktifkan dan tetap terlihat oleh tenant.');
    }

    private function validateBank(Request $request, ?LearningQuestionBank $bank = null): array
    {
        $data = $request->validate([
            'learning_classical_id' => ['required', Rule::exists('learning_classicals', 'id')],
            'learning_material_id' => [
                'required',
                Rule::exists('learning_materials', 'id'),
                Rule::unique('learning_question_banks', 'learning_material_id')->ignore($bank?->id),
            ],
        ]);
        $classical = LearningClassical::query()->findOrFail($data['learning_classical_id']);
        $material = LearningMaterial::query()->findOrFail($data['learning_material_id']);
        $this->assertManagedClassical($classical);
        abort_unless($material->learning_classical_id === $classical->id, 422, 'Materi tidak berada pada klasikal yang dipilih.');

        return $data + ['name' => $material->title, 'description' => null];
    }

    private function validateQuestion(Request $request): array
    {
        return $request->validate([
            'prompt' => ['required', 'string', 'max:5000'],
            'option_a' => ['required', 'string', 'max:2000'],
            'option_b' => ['required', 'string', 'max:2000'],
            'option_c' => ['required', 'string', 'max:2000'],
            'option_d' => ['required', 'string', 'max:2000'],
            'option_e' => ['required', 'string', 'max:2000'],
            'correct_option' => ['required', Rule::in(['A', 'B', 'C', 'D', 'E'])],
            'is_active' => ['required', 'boolean'],
        ]);
    }

    private function assertManagedClassical(LearningClassical $classical): void
    {
        $classical->loadMissing('stage');
        abort_unless($classical->stage?->slug === self::MANAGED_STAGE_SLUG, 404);
        abort_unless(in_array((int) $classical->sort_order, [1, 2, 3], true), 404);
    }

    private function assertManagedMaterial(LearningMaterial $material): void
    {
        $material->loadMissing('classical.stage');
        $this->assertManagedClassical($material->classical);
    }

    private function assertManagedBank(LearningQuestionBank $bank): void
    {
        $bank->loadMissing('material.classical.stage');
        abort_unless($bank->material?->classical?->stage?->slug === self::MANAGED_STAGE_SLUG, 404);
        abort_unless($bank->learning_classical_id === $bank->material->learning_classical_id, 404);
    }

    private function deactivateInvalidSetting(int $materialId): void
    {
        $setting = LearningAssessmentSetting::query()
            ->where('learning_material_id', $materialId)
            ->where('is_active', true)
            ->first();
        if (! $setting) {
            return;
        }

        $questions = LearningQuestion::query()
            ->where('is_active', true)
            ->whereHas('bank', fn ($query) => $query
                ->where('learning_material_id', $materialId));
        $availableCount = $questions->count();
        if ($availableCount < $setting->pre_question_count || $availableCount < $setting->post_question_count) {
            $setting->update(['is_active' => false]);
        }
    }
}
