<?php

namespace Database\Seeders;

use App\Models\LearningAssessmentSetting;
use App\Models\LearningMaterial;
use App\Models\LearningQuestionBank;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ClientLearningAssessmentSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/client_learning_questions.json');
        $packages = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        if (count($packages) !== 8) {
            throw new RuntimeException('Data soal client harus terdiri dari delapan kelompok materi.');
        }

        DB::transaction(function () use ($packages) {
            foreach ($packages as $package) {
                $material = LearningMaterial::query()
                    ->where('title', $package['title'])
                    ->whereHas('classical.stage', fn ($query) => $query->where('slug', 'inkubasi'))
                    ->firstOrFail();

                if (count($package['questions']) !== 20) {
                    throw new RuntimeException("Materi {$package['title']} harus memiliki 20 soal.");
                }

                $material->update([
                    'description' => $package['description'],
                    'is_published' => true,
                ]);

                $bank = LearningQuestionBank::query()->updateOrCreate(
                    ['learning_material_id' => $material->id],
                    [
                        'learning_classical_id' => $material->learning_classical_id,
                        'name' => $material->title,
                        'description' => 'Kumpulan 20 soal dari dokumen client. Sistem memilih dan mengacak 10 soal untuk pre-test maupun post-test.',
                    ],
                );

                $bank->questions()->delete();
                foreach ($package['questions'] as $index => $question) {
                    $options = $question['options'];
                    $bank->questions()->create([
                        'prompt' => $question['prompt'],
                        'option_a' => $options['A'],
                        'option_b' => $options['B'],
                        'option_c' => $options['C'],
                        'option_d' => $options['D'],
                        'option_e' => $options['E'],
                        'correct_option' => $question['correct_option'],
                        'is_active' => true,
                        'sort_order' => $index + 1,
                    ]);
                }

                LearningAssessmentSetting::query()->updateOrCreate(
                    ['learning_material_id' => $material->id],
                    [
                        'learning_classical_id' => $material->learning_classical_id,
                        'pre_question_count' => 10,
                        'post_question_count' => 10,
                        'duration_minutes' => 20,
                        'max_attempts' => 3,
                        'passing_score' => 70,
                        'randomize_questions' => true,
                        'is_active' => true,
                    ],
                );
            }
        });
    }
}
