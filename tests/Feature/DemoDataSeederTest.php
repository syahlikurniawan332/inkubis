<?php

namespace Tests\Feature;

use App\Models\FormPendaftaran;
use App\Models\InkubisProgram;
use App\Models\InkubisTenant;
use App\Models\LearningAssessmentSetting;
use App\Models\LearningMaterial;
use App\Models\LearningQuestion;
use App\Models\LearningQuestionBank;
use App\Models\PostIncubationPeriod;
use App\Models\PostIncubationReport;
use App\Models\TenantStageTransition;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_creates_complete_rerunnable_dataset(): void
    {
        Storage::fake('google');

        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoDataSeeder::class);

        $this->assertDemoCounts();
        $this->assertCount(6, Storage::disk('google')->allFiles('/'));
        $this->assertTrue(Hash::check(
            'DemoInkubis2026!',
            User::query()->where('email', 'peserta01@demo.inkubis.test')->value('password'),
        ));

        $this->seed(DemoDataSeeder::class);

        $this->assertDemoCounts();
        $this->assertCount(6, Storage::disk('google')->allFiles('/'));
    }

    private function assertDemoCounts(): void
    {
        $this->assertDatabaseCount('users', 7);
        $this->assertSame(1, User::query()->where('role', 'super_admin')->count());
        $this->assertSame(4, User::query()->where('role', 'user')->count());
        $this->assertSame(2, User::query()->where('role', 'tenant')->count());
        $this->assertSame(2, InkubisProgram::query()->count());
        $this->assertSame(6, FormPendaftaran::query()->count());
        $this->assertSame(2, InkubisTenant::query()->count());
        $this->assertSame(2, PostIncubationPeriod::query()->count());
        $this->assertSame(2, PostIncubationReport::query()->count());
        $this->assertSame(1, TenantStageTransition::query()->count());
        $this->assertSame(8, LearningMaterial::query()
            ->whereHas('classical.stage', fn ($query) => $query->where('slug', 'inkubasi'))
            ->count());
        $this->assertSame(8, LearningQuestionBank::query()->count());
        $this->assertSame(160, LearningQuestion::query()->count());
        $this->assertSame(8, LearningAssessmentSetting::query()->where('is_active', true)->count());
        $this->assertSame(160, LearningQuestion::query()->whereNotNull('option_e')->count());
        $this->assertDatabaseHas('learning_questions', [
            'prompt' => 'Apa yang dimaksud dengan Business Model Canvas (BMC)?',
            'correct_option' => 'B',
        ]);
        $this->assertDatabaseHas('learning_questions', [
            'prompt' => 'Seorang pekerja berhasil mencapai target produksi, tetapi masih menghasilkan banyak produk cacat. Tindakan pemilik yang paling tepat adalah ...',
            'correct_option' => 'B',
        ]);
    }
}
