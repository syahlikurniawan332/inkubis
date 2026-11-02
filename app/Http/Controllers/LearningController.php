<?php

namespace App\Http\Controllers;

use App\Models\LearningStage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LearningController extends Controller
{
    public function show(Request $request, LearningStage $stage): Response
    {
        $role = $request->user()->role;
        $canPreviewDrafts = in_array($role, ['admin', 'super_admin'], true);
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
                $materialQuery->with(['submaterials' => function ($submaterialQuery) use ($canPreviewDrafts) {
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
                }]);
            }]);
        }]);

        return Inertia::render('Learning/Show', [
            'stage' => $stage,
            'canPreviewDrafts' => $canPreviewDrafts,
        ]);
    }
}
