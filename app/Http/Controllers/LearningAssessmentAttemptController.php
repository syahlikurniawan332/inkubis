<?php

namespace App\Http\Controllers;

use App\Models\LearningAssessmentAttempt;
use App\Models\LearningMaterial;
use App\Models\LearningQuestion;
use App\Models\LearningStage;
use App\Support\LearningPathProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LearningAssessmentAttemptController extends Controller
{
    public function show(Request $request, LearningStage $stage, LearningMaterial $material, string $type, LearningPathProgress $progress): Response|RedirectResponse
    {
        $this->assertMaterial($stage, $material, $type);
        $material->loadMissing('assessmentSetting', 'classical.stage');
        $state = $progress->forUser($request->user())[$material->id] ?? null;
        abort_unless($state && $state['unlocked'] && $state['test_active'], 403, 'Tes belum dapat dibuka.');
        abort_if($type === 'post' && ! $state['post_unlocked'], 403, 'Selesaikan seluruh materi sebelum membuka post-test.');

        $completed = LearningAssessmentAttempt::query()
            ->where('user_id', $request->user()->id)
            ->where('learning_material_id', $material->id)
            ->where('type', $type)
            ->whereNotNull('submitted_at')
            ->latest('attempt_number')
            ->first();
        if ($type === 'pre' && $completed) {
            return to_route('learning.show', $stage)->with('success', 'Pre-test materi ini sudah diselesaikan.');
        }
        if ($type === 'post' && $completed?->passed) {
            return to_route('learning.show', $stage)->with('success', 'Post-test materi ini sudah lulus.');
        }

        $attempt = LearningAssessmentAttempt::query()
            ->where('user_id', $request->user()->id)
            ->where('learning_material_id', $material->id)
            ->where('type', $type)
            ->whereNull('submitted_at')
            ->first();

        $attemptCount = LearningAssessmentAttempt::query()
            ->where('user_id', $request->user()->id)
            ->where('learning_material_id', $material->id)
            ->where('type', $type)
            ->count();
        $limit = $type === 'pre' ? 1 : $material->assessmentSetting->max_attempts;
        abort_if(! $attempt && $attemptCount >= $limit, 403, 'Batas percobaan tes sudah habis.');

        if (! $attempt) {
            $questionCount = $type === 'pre' ? $material->assessmentSetting->pre_question_count : $material->assessmentSetting->post_question_count;
            $questionIds = LearningQuestion::query()
                ->where('is_active', true)
                ->whereHas('bank', fn ($query) => $query->where('learning_material_id', $material->id))
                ->when($material->assessmentSetting->randomize_questions, fn ($query) => $query->inRandomOrder(), fn ($query) => $query->orderBy('sort_order'))
                ->limit($questionCount)
                ->pluck('id')
                ->all();
            abort_unless(count($questionIds) === $questionCount, 422, 'Jumlah soal aktif belum mencukupi.');
            $attempt = LearningAssessmentAttempt::query()->create([
                'user_id' => $request->user()->id,
                'learning_material_id' => $material->id,
                'type' => $type,
                'attempt_number' => $attemptCount + 1,
                'question_ids' => $questionIds,
                'started_at' => now(),
            ]);
        }

        $questions = LearningQuestion::query()->whereIn('id', $attempt->question_ids)->get()->sortBy(fn ($question) => array_search($question->id, $attempt->question_ids, true))->values();

        return Inertia::render('Learning/Assessment', [
            'stage' => $stage->only('name', 'slug'),
            'material' => $material->only('id', 'title'),
            'attempt' => $attempt->only('id', 'type', 'attempt_number', 'started_at'),
            'durationMinutes' => $material->assessmentSetting->duration_minutes,
            'remainingSeconds' => max(0, (int) now()->diffInSeconds($attempt->started_at->copy()->addMinutes($material->assessmentSetting->duration_minutes), false)),
            'questions' => $questions->map(function ($question) use ($material) {
                $options = collect(['A', 'B', 'C', 'D', 'E'])
                    ->map(fn ($key) => ['key' => $key, 'text' => $question->{'option_'.strtolower($key)}])
                    ->filter(fn ($option) => filled($option['text']))
                    ->values();

                return [
                    'id' => $question->id,
                    'prompt' => $question->prompt,
                    // Pertanyaan boleh diacak, tetapi label opsi harus tetap A-E
                    // agar konsisten dengan sumber soal dan mudah dibaca tenant.
                    'options' => $options,
                ];
            }),
        ]);
    }

    public function submit(Request $request, LearningAssessmentAttempt $attempt): RedirectResponse
    {
        abort_unless($attempt->user_id === $request->user()->id && ! $attempt->submitted_at, 403);
        $setting = $attempt->material->assessmentSetting;
        abort_unless($setting?->is_active, 403, 'Tes telah dinonaktifkan oleh pengelola.');
        $timedOut = $request->boolean('timed_out') || now()->greaterThanOrEqualTo($attempt->started_at->copy()->addMinutes($setting->duration_minutes));
        $answerCountRule = $timedOut ? 'max:'.count($attempt->question_ids) : 'size:'.count($attempt->question_ids);
        $data = $request->validate([
            'answers' => ['present', 'array', $answerCountRule],
            'answers.*' => [Rule::in(['A', 'B', 'C', 'D', 'E'])],
            'timed_out' => ['sometimes', 'boolean'],
        ]);
        $questions = LearningQuestion::query()->whereIn('id', $attempt->question_ids)->get()->keyBy('id');
        $correct = collect($attempt->question_ids)->filter(fn ($id) => ($data['answers'][$id] ?? null) === $questions->get($id)?->correct_option)->count();
        $score = (int) round(($correct / count($attempt->question_ids)) * 100);
        DB::transaction(fn () => $attempt->update([
            'answers' => $data['answers'],
            'score' => $score,
            'passed' => $attempt->type === 'pre' || $score >= $setting->passing_score,
            'submitted_at' => now(),
        ]));

        $message = $timedOut
            ? "Waktu tes habis. Jawaban yang terisi telah dikirim dengan nilai {$score}."
            : ($attempt->type === 'pre'
                ? "Pre-test selesai dengan nilai {$score}. Materi pertama sudah terbuka."
                : ($score >= $setting->passing_score ? "Post-test lulus dengan nilai {$score}. Materi berikutnya sudah terbuka." : "Nilai post-test {$score}. Nilai minimum {$setting->passing_score}; silakan coba kembali."));

        return to_route('learning.show', $attempt->material->classical->stage)->with('success', $message);
    }

    private function assertMaterial(LearningStage $stage, LearningMaterial $material, string $type): void
    {
        abort_unless(in_array($type, ['pre', 'post'], true), 404);
        $material->loadMissing('classical.stage');
        abort_unless($stage->slug === 'inkubasi' && $material->classical?->stage?->is($stage) && $material->is_published, 404);
    }
}
