<?php

namespace App\Support;

use App\Models\LearningAssessmentAttempt;
use App\Models\LearningLessonProgress;
use App\Models\LearningMaterial;
use App\Models\User;
use Illuminate\Support\Collection;

class LearningPathProgress
{
    public function forUser(User $user): array
    {
        $materials = LearningMaterial::query()
            ->where('is_published', true)
            ->whereHas('classical.stage', fn ($query) => $query->where('slug', 'inkubasi'))
            ->with([
                'classical:id,learning_stage_id,sort_order',
                'assessmentSetting:id,learning_material_id,is_active,max_attempts,passing_score',
                'submaterials' => fn ($query) => $query->where('is_published', true)->with([
                    'lessons' => fn ($lessonQuery) => $lessonQuery
                        ->whereNotNull('drive_url')
                        ->where('drive_url', '!=', '')
                        ->select('id', 'learning_material_id', 'learning_submaterial_id', 'sort_order'),
                ]),
            ])
            ->get()
            ->sortBy(fn ($material) => sprintf('%05d.%05d.%05d', $material->classical->sort_order, $material->sort_order, $material->id))
            ->values();

        $attempts = LearningAssessmentAttempt::query()->where('user_id', $user->id)->whereNotNull('submitted_at')->get()->groupBy('learning_material_id');
        $lessonIds = $materials->flatMap(fn ($material) => $material->submaterials->flatMap->lessons)->pluck('id');
        $lessonProgress = LearningLessonProgress::query()->where('user_id', $user->id)->whereIn('learning_lesson_id', $lessonIds)->get()->keyBy('learning_lesson_id');

        return $this->build($materials, $attempts, $lessonProgress);
    }

    private function build(Collection $materials, Collection $attempts, Collection $lessonProgress): array
    {
        $states = [];
        $previousMaterialPassed = true;

        foreach ($materials as $material) {
            $materialAttempts = $attempts->get($material->id, collect());
            $preAttempt = $materialAttempts->where('type', 'pre')->sortByDesc('attempt_number')->first();
            $postAttempts = $materialAttempts->where('type', 'post');
            $postAttempt = $postAttempts->sortByDesc('attempt_number')->first();
            $testActive = (bool) $material->assessmentSetting?->is_active;
            $materialUnlocked = $previousMaterialPassed;
            $preCompleted = (bool) $preAttempt;
            $lessonGate = $materialUnlocked && $testActive && $preCompleted;
            $lessonStates = [];
            $lessonCount = 0;
            $completedLessonCount = 0;

            foreach ($material->submaterials as $submaterial) {
                foreach ($submaterial->lessons as $lesson) {
                    $progress = $lessonProgress->get($lesson->id);
                    $completed = (bool) $progress?->completed_at;
                    $lessonStates[$lesson->id] = [
                        'unlocked' => $lessonGate,
                        'opened' => (bool) $progress?->opened_at,
                        'completed' => $completed,
                    ];
                    $lessonCount++;
                    $completedLessonCount += $completed ? 1 : 0;
                    $lessonGate = $lessonGate && $completed;
                }
            }

            $postUnlocked = $materialUnlocked && $testActive && $preCompleted && $lessonCount > 0 && $lessonCount === $completedLessonCount;
            $postPassed = (bool) $postAttempts->firstWhere('passed', true);
            $states[$material->id] = [
                'unlocked' => $materialUnlocked,
                'test_active' => $testActive,
                'pre_completed' => $preCompleted,
                'pre_score' => $preAttempt?->score,
                'lessons' => $lessonStates,
                'lesson_count' => $lessonCount,
                'completed_lesson_count' => $completedLessonCount,
                'post_unlocked' => $postUnlocked,
                'post_completed' => (bool) $postAttempt,
                'post_passed' => $postPassed,
                'post_score' => $postAttempt?->score,
                'post_attempts' => $postAttempts->count(),
            ];
            $previousMaterialPassed = $postPassed;
        }

        return $states;
    }
}
