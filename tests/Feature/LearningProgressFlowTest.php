<?php

namespace Tests\Feature;

use App\Models\LearningAssessmentSetting;
use App\Models\LearningMaterial;
use App\Models\LearningQuestionBank;
use App\Models\User;
use Database\Seeders\LearningContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LearningProgressFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_must_finish_pretest_lessons_and_posttest_in_order(): void
    {
        $this->withoutVite();
        $this->seed(LearningContentSeeder::class);
        $tenant = User::factory()->create(['role' => 'tenant']);
        $materials = LearningMaterial::query()
            ->whereHas('classical.stage', fn ($query) => $query->where('slug', 'inkubasi'))
            ->with('classical', 'submaterials.lessons')
            ->orderBy('learning_classical_id')
            ->orderBy('sort_order')
            ->limit(2)
            ->get();
        $first = $materials[0];
        $second = $materials[1];
        $this->publishMaterial($first);
        $this->publishMaterial($second);

        $bank = LearningQuestionBank::query()->create([
            'learning_classical_id' => $first->learning_classical_id,
            'learning_material_id' => $first->id,
            'name' => $first->title,
        ]);
        $question = $bank->questions()->create([
            'prompt' => 'Jawaban yang benar?', 'option_a' => 'A', 'option_b' => 'Benar',
            'option_c' => 'C', 'option_d' => 'D', 'option_e' => 'E', 'correct_option' => 'B',
            'is_active' => true, 'sort_order' => 1,
        ]);
        $setting = LearningAssessmentSetting::query()->create([
            'learning_classical_id' => $first->learning_classical_id,
            'learning_material_id' => $first->id,
            'pre_question_count' => 1, 'post_question_count' => 1, 'duration_minutes' => 10,
            'max_attempts' => 2, 'passing_score' => 70, 'randomize_questions' => true, 'is_active' => false,
        ]);

        $lessons = $first->submaterials->where('is_published', true)->flatMap->lessons->values();
        $this->actingAs($tenant)
            ->get(route('learning.assessments.show', ['inkubasi', $first, 'pre']))
            ->assertForbidden();
        $setting->update(['is_active' => true]);
        $this->actingAs($tenant)
            ->post(route('learning.lessons.open', $lessons[0]))
            ->assertForbidden();

        $this->get(route('learning.assessments.show', ['inkubasi', $first, 'pre']))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Learning/Assessment')
                ->has('questions', 1)
                ->where('questions.0.options.0.key', 'A')
                ->where('questions.0.options.1.key', 'B')
                ->where('questions.0.options.2.key', 'C')
                ->where('questions.0.options.3.key', 'D')
                ->where('questions.0.options.4.key', 'E')
                ->where('remainingSeconds', fn ($seconds) => $seconds > 0 && $seconds <= 600));
        $preAttempt = $tenant->learningAssessmentAttempts()->where('type', 'pre')->firstOrFail();
        $preAttempt->update(['started_at' => now()->subMinutes(11)]);
        $this->post(route('learning.assessments.submit', $preAttempt), ['answers' => [], 'timed_out' => true])->assertRedirect();
        $this->assertSame(0, $preAttempt->fresh()->score);

        foreach ($lessons as $lesson) {
            $this->post(route('learning.lessons.open', $lesson))->assertRedirect();
            $this->post(route('learning.lessons.complete', $lesson))->assertRedirect();
        }

        $this->get(route('learning.assessments.show', ['inkubasi', $first, 'post']))
            ->assertInertia(fn (Assert $page) => $page->component('Learning/Assessment')->where('attempt.type', 'post'));
        $postAttempt = $tenant->learningAssessmentAttempts()->where('type', 'post')->firstOrFail();
        $this->post(route('learning.assessments.submit', $postAttempt), ['answers' => [$question->id => 'B']])->assertRedirect();

        $this->get('/materi-inkubasi/inkubasi')->assertInertia(fn (Assert $page) => $page
            ->where("learningProgress.{$first->id}.post_passed", true)
            ->where("learningProgress.{$second->id}.unlocked", true));
    }

    private function publishMaterial(LearningMaterial $material): void
    {
        $material->update(['is_published' => true]);
        $submaterial = $material->submaterials->first();
        $submaterial->update(['is_published' => true]);
        $submaterial->lessons->each(fn ($lesson, $index) => $lesson->update([
            'drive_url' => 'https://drive.google.com/file/d/video-'.$material->id.'-'.$index.'/view',
        ]));
    }
}
