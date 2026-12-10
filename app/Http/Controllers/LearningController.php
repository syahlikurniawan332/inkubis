<?php

namespace App\Http\Controllers;

use App\Models\LearningStage;
use App\Support\LearningPathProgress;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LearningController extends Controller
{
    public function show(Request $request, LearningStage $stage, LearningPathProgress $progress): Response
    {
        $role = $request->user()->role;
        $canPreviewDrafts = $role === 'super_admin';
        $stage->load(['classicals' => function ($classicalQuery) use ($canPreviewDrafts) {
            $classicalQuery->whereHas('materials', function ($materialQuery) use ($canPreviewDrafts) {
                if (! $canPreviewDrafts) {
                    $materialQuery->where('is_published', true)
                        ->whereHas('submaterials', fn ($submaterialQuery) => $submaterialQuery
                            ->where('is_published', true)
                            ->whereHas('lessons', fn ($lessonQuery) => $lessonQuery
                                ->whereNotNull('drive_url')
                                ->where('drive_url', '!=', '')));
                }
            });
            $classicalQuery->with(['materials' => function ($materialQuery) use ($canPreviewDrafts) {
                if (! $canPreviewDrafts) {
                    $materialQuery->where('is_published', true)
                        ->whereHas('submaterials', fn ($submaterialQuery) => $submaterialQuery
                            ->where('is_published', true)
                            ->whereHas('lessons', fn ($lessonQuery) => $lessonQuery
                                ->whereNotNull('drive_url')
                                ->where('drive_url', '!=', '')));
                }
                $materialQuery->with([
                    'assessmentSetting:id,learning_material_id,pre_question_count,post_question_count,duration_minutes,max_attempts,passing_score,is_active',
                    'submaterials' => function ($submaterialQuery) use ($canPreviewDrafts) {
                        if (! $canPreviewDrafts) {
                            $submaterialQuery->where('is_published', true)
                                ->whereHas('lessons', fn ($lessonQuery) => $lessonQuery
                                    ->whereNotNull('drive_url')
                                    ->where('drive_url', '!=', ''));
                        }
                        $submaterialQuery->with(['lessons' => function ($lessonQuery) use ($canPreviewDrafts) {
                            if (! $canPreviewDrafts) {
                                $lessonQuery->whereNotNull('drive_url')->where('drive_url', '!=', '');
                            }
                        }]);
                    },
                ]);
            }]);
        }]);

        return Inertia::render('Learning/Show', [
            'stage' => $stage,
            'canPreviewDrafts' => $canPreviewDrafts,
            'bootcampFlow' => [
                'enabled' => $stage->slug === 'inkubasi',
                'mode' => 'configured',
                'sequentialLockEnabled' => $stage->slug === 'inkubasi' && $role === 'tenant',
            ],
            'learningProgress' => $stage->slug === 'inkubasi' && $role === 'tenant' ? $progress->forUser($request->user()) : [],
        ]);
    }
}
