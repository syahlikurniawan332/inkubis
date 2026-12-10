<?php

namespace App\Http\Controllers;

use App\Models\LearningLesson;
use App\Models\LearningLessonProgress;
use App\Support\LearningPathProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LearningLessonProgressController extends Controller
{
    public function open(Request $request, LearningLesson $lesson, LearningPathProgress $path): RedirectResponse
    {
        $this->assertUnlocked($request, $lesson, $path);
        LearningLessonProgress::query()->updateOrCreate(
            ['user_id' => $request->user()->id, 'learning_lesson_id' => $lesson->id],
            ['opened_at' => now()],
        );

        return back();
    }

    public function complete(Request $request, LearningLesson $lesson, LearningPathProgress $path): RedirectResponse
    {
        $this->assertUnlocked($request, $lesson, $path);
        $progress = LearningLessonProgress::query()
            ->where('user_id', $request->user()->id)
            ->where('learning_lesson_id', $lesson->id)
            ->first();
        abort_unless($progress?->opened_at, 422, 'Buka video terlebih dahulu sebelum menandainya selesai.');
        $progress->update(['completed_at' => now()]);

        return back()->with('success', 'Video selesai. Bagian berikutnya sudah terbuka.');
    }

    private function assertUnlocked(Request $request, LearningLesson $lesson, LearningPathProgress $path): void
    {
        $state = $path->forUser($request->user())[$lesson->learning_material_id] ?? null;
        abort_unless($state && ($state['lessons'][$lesson->id]['unlocked'] ?? false), 403, 'Selesaikan bagian sebelumnya terlebih dahulu.');
    }
}
