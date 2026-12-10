<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LearningAssessmentController;
use App\Http\Controllers\Admin\LearningContentController;
use App\Http\Controllers\Admin\ManajemenProgramController;
use App\Http\Controllers\Admin\ManajemenUserController;
use App\Http\Controllers\Admin\MonitoringController;
use App\Http\Controllers\Admin\ProgressValidationController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\FormalEvaluationController;
use App\Http\Controllers\FormalEvaluationEvidenceController;
use App\Http\Controllers\FormPendaftaranController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LearningAssessmentAttemptController;
use App\Http\Controllers\LearningController;
use App\Http\Controllers\LearningLessonProgressController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\TenantProgressReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'welcome'])->name('welcome');

// Google Login
Route::get('/auth-google-redirect', [AuthenticatedSessionController::class, 'google_redirect']);
Route::get('/auth-google-callback', [AuthenticatedSessionController::class, 'google_callback']);

Route::get('/dashboard', [HomeController::class, 'dashboard'])->middleware(['auth'])->name('dashboard');

Route::get('/form-pendaftaran/{program}', [FormPendaftaranController::class, 'index'])->middleware(['auth'])->name('form-pendaftaran');
Route::post('/form-pendaftaran/{program}', [FormPendaftaranController::class, 'submit'])->middleware(['auth'])->name('form-pendaftaran.submit');
Route::get('/pendaftaran-saya/{registration}', [FormPendaftaranController::class, 'show'])->middleware('auth')->name('applications.show');
Route::post('/pendaftaran-saya/{registration}/berkas', [FormPendaftaranController::class, 'resubmitDocuments'])->middleware(['auth', 'role:user'])->name('applications.documents.resubmit');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/materi-inkubasi/{stage}', [LearningController::class, 'show'])
        ->middleware('role:tenant,super_admin')
        ->name('learning.show');
});

// Super Admin routes
Route::get('/admin-dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'role:super_admin'])->name('admin.dashboard');
Route::get('/monitoring-tenant', [MonitoringController::class, 'index'])->middleware(['auth', 'role:super_admin'])->name('admin.monitoring.index');
Route::post('/monitoring-tenant/{program}/indicators', [MonitoringController::class, 'storeIndicator'])->middleware(['auth', 'role:super_admin'])->name('admin.monitoring.indicators.store');
Route::patch('/monitoring-tenant/{program}/indicators/{indicator}', [MonitoringController::class, 'updateIndicator'])->middleware(['auth', 'role:super_admin'])->name('admin.monitoring.indicators.update');
Route::delete('/monitoring-tenant/{program}/indicators/{indicator}', [MonitoringController::class, 'destroyIndicator'])->middleware(['auth', 'role:super_admin'])->name('admin.monitoring.indicators.destroy');

Route::middleware(['auth', 'role:super_admin'])->prefix('evaluasi-formal')->name('admin.evaluations.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Admin\FormalEvaluationController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\Admin\FormalEvaluationController::class, 'store'])->name('store');
    Route::get('/{evaluation}', [\App\Http\Controllers\Admin\FormalEvaluationController::class, 'show'])->name('show');
    Route::put('/{evaluation}', [\App\Http\Controllers\Admin\FormalEvaluationController::class, 'update'])->name('update');
    Route::patch('/{evaluation}/review', [\App\Http\Controllers\Admin\FormalEvaluationController::class, 'review'])->name('review');
});

Route::get('/kelola-user', [ManajemenUserController::class, 'index'])->middleware(['auth', 'role:super_admin'])->name('admin.kelola-user');
Route::delete('/kelola-user/{user}/delete', [ManajemenUserController::class, 'destroy'])->middleware(['auth', 'role:super_admin'])->name('admin.deleteUser');

Route::get('/kelola-program', [ManajemenProgramController::class, 'index'])->middleware(['auth', 'role:super_admin'])->name('admin.kelola-program');
Route::post('/add-program', [ManajemenProgramController::class, 'add'])->middleware(['auth', 'role:super_admin'])->name('admin.add-program');
Route::post('/pendaftaran-program', [ManajemenProgramController::class, 'addPendaftaran'])->middleware(['auth', 'role:super_admin'])->name('admin.add-pendaftaran');
Route::put('/pendaftaran-program/{id}', [ManajemenProgramController::class, 'updatePendaftaran'])->middleware(['auth', 'role:super_admin'])->name('admin.update-pendaftaran');
Route::patch('/update-program/{id}', [ManajemenProgramController::class, 'update'])->middleware(['auth', 'role:super_admin'])->name('admin.update-program');
Route::delete('/delete-program/{id}', [ManajemenProgramController::class, 'destroy'])->middleware(['auth', 'role:super_admin'])->name('admin.delete-program');

Route::middleware(['auth', 'role:super_admin'])->prefix('kelola-materi')->name('admin.learning.')->group(function () {
    Route::get('/', [LearningContentController::class, 'index'])->name('index');
    Route::get('/bank-soal', [LearningContentController::class, 'questionBanks'])->name('question-banks.index');
    Route::get('/pengaturan-tes', [LearningContentController::class, 'assessmentSettings'])->name('assessments.index');
    Route::post('/materi', [LearningContentController::class, 'storeMaterial'])->name('materials.store');
    Route::patch('/materi/{material}', [LearningContentController::class, 'updateMaterial'])->name('materials.update');
    Route::patch('/materi/{material}/urutan', [LearningContentController::class, 'moveMaterial'])->name('materials.move');
    Route::delete('/materi/{material}', [LearningContentController::class, 'destroyMaterial'])->name('materials.destroy');
    Route::post('/submateri', [LearningContentController::class, 'storeSubmaterial'])->name('submaterials.store');
    Route::patch('/submateri/{submaterial}', [LearningContentController::class, 'updateSubmaterial'])->name('submaterials.update');
    Route::patch('/submateri/{submaterial}/urutan', [LearningContentController::class, 'moveSubmaterial'])->name('submaterials.move');
    Route::delete('/submateri/{submaterial}', [LearningContentController::class, 'destroySubmaterial'])->name('submaterials.destroy');
    Route::post('/bank-soal', [LearningAssessmentController::class, 'storeBank'])->name('question-banks.store');
    Route::patch('/bank-soal/{bank}', [LearningAssessmentController::class, 'updateBank'])->name('question-banks.update');
    Route::delete('/bank-soal/{bank}', [LearningAssessmentController::class, 'destroyBank'])->name('question-banks.destroy');
    Route::post('/bank-soal/{bank}/soal', [LearningAssessmentController::class, 'storeQuestion'])->name('questions.store');
    Route::patch('/soal/{question}', [LearningAssessmentController::class, 'updateQuestion'])->name('questions.update');
    Route::delete('/soal/{question}', [LearningAssessmentController::class, 'destroyQuestion'])->name('questions.destroy');
    Route::get('/template-soal', [LearningAssessmentController::class, 'template'])->name('question-import.template');
    Route::post('/bank-soal/{bank}/impor/pratinjau', [LearningAssessmentController::class, 'previewImport'])->name('question-import.preview');
    Route::post('/bank-soal/{bank}/impor', [LearningAssessmentController::class, 'storeImport'])->name('question-import.store');
    Route::patch('/pengaturan-tes/{material}', [LearningAssessmentController::class, 'updateSetting'])->name('assessments.update');
});

// Tenant Routes
Route::get('/tenant-dashboard', [TenantController::class, 'dashboard'])->middleware(['auth', 'role:tenant'])->name('tenant.dashboard');
Route::middleware(['auth', 'role:tenant'])->prefix('pembelajaran')->name('learning.')->group(function () {
    Route::get('/{stage}/materi/{material}/tes/{type}', [LearningAssessmentAttemptController::class, 'show'])->name('assessments.show');
    Route::post('/tes/{attempt}', [LearningAssessmentAttemptController::class, 'submit'])->name('assessments.submit');
    Route::post('/video/{lesson}/buka', [LearningLessonProgressController::class, 'open'])->name('lessons.open');
    Route::post('/video/{lesson}/selesai', [LearningLessonProgressController::class, 'complete'])->name('lessons.complete');
});

Route::get('/tenant-profile', [TenantController::class, 'profile'])->middleware(['auth', 'role:tenant'])->name('tenant.profile');
Route::get('/tenant-reports', [TenantProgressReportController::class, 'index'])->middleware(['auth', 'role:tenant'])->name('tenant.progress.index');
Route::post('/tenant-reports', [TenantProgressReportController::class, 'store'])->middleware(['auth', 'role:tenant'])->name('tenant.progress.store');
Route::post('/tenant-reports/{report}/submit', [TenantProgressReportController::class, 'submit'])->middleware(['auth', 'role:tenant'])->name('tenant.progress.submit');
Route::post('/tenant-reports/{report}/evidences', [TenantProgressReportController::class, 'uploadEvidence'])->middleware(['auth', 'role:tenant'])->name('tenant.progress.evidences.store');
Route::get('/tenant-report-evidences/{evidence}/file', [TenantProgressReportController::class, 'evidenceFile'])->middleware('auth')->name('tenant.progress.evidences.file');
Route::delete('/tenant-report-evidences/{evidence}', [TenantProgressReportController::class, 'deleteEvidence'])->middleware(['auth', 'role:tenant'])->name('tenant.progress.evidences.destroy');

Route::middleware(['auth', 'role:tenant'])->prefix('tenant-evaluations')->name('tenant.evaluations.')->group(function () {
    Route::get('/', [FormalEvaluationController::class, 'index'])->name('index');
    Route::get('/{evaluation}', [FormalEvaluationController::class, 'show'])->name('show');
    Route::put('/{evaluation}', [FormalEvaluationController::class, 'update'])->name('update');
    Route::post('/{evaluation}/submit', [FormalEvaluationController::class, 'submit'])->name('submit');
});

Route::post('/formal-evaluations/{evaluation}/evidences', [FormalEvaluationEvidenceController::class, 'store'])->middleware('auth')->name('formal-evaluations.evidences.store');
Route::get('/formal-evaluation-evidences/{evidence}/file', [FormalEvaluationEvidenceController::class, 'file'])->middleware('auth')->name('formal-evaluations.evidences.file');
Route::delete('/formal-evaluation-evidences/{evidence}', [FormalEvaluationEvidenceController::class, 'destroy'])->middleware('auth')->name('formal-evaluations.evidences.destroy');

Route::get('/tenant-profile/regions/{level}', [TenantController::class, 'regionOptions'])->middleware(['auth', 'role:tenant'])->name('tenant.regions');

Route::patch('/tenant-profile', [TenantController::class, 'update'])->middleware(['auth', 'role:tenant'])->name('tenant.profile.update');

Route::middleware(['auth', 'role:super_admin'])->prefix('registrations/{registration}')->name('admin.registrations.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Admin\PendaftaranController::class, 'show'])->name('show');
    Route::patch('/documents', [\App\Http\Controllers\Admin\PendaftaranController::class, 'reviewDocuments'])->name('documents.review');
    Route::patch('/interview/schedule', [\App\Http\Controllers\Admin\PendaftaranController::class, 'scheduleInterview'])->name('interview.schedule');
    Route::patch('/interview/decision', [\App\Http\Controllers\Admin\PendaftaranController::class, 'decideInterview'])->name('interview.decision');
    Route::patch('/field-validation/decision', [\App\Http\Controllers\Admin\PendaftaranController::class, 'decideFieldVisit'])->name('field.decision');
    Route::patch('/finalize', [\App\Http\Controllers\Admin\PendaftaranController::class, 'finalize'])->name('finalize');
});
Route::get('/registrations/{registration}/file', [\App\Http\Controllers\Admin\PendaftaranController::class, 'download'])->middleware('auth')->name('registration.file');
Route::post('/documents', [\App\Http\Controllers\DocumentController::class, 'store'])->middleware('auth')->name('documents.store');
Route::get('/documents/{document}/file', [\App\Http\Controllers\DocumentController::class, 'file'])->middleware('auth')->name('documents.file');
Route::patch('/documents/{document}/validate', [\App\Http\Controllers\DocumentController::class, 'validateDocument'])->middleware(['auth', 'role:super_admin'])->name('documents.validate');
Route::delete('/documents/{document}', [\App\Http\Controllers\DocumentController::class, 'destroy'])->middleware('auth')->name('documents.destroy');
Route::post('/tenant-profile/products', [TenantController::class, 'addProducts'])->middleware(['auth', 'role:tenant'])->name('tenant.products.store');
Route::patch('/tenant-profile/products/{photo}', [TenantController::class, 'updateProduct'])->middleware(['auth', 'role:tenant'])->name('tenant.products.update');
Route::delete('/tenant-profile/products/{photo}', [TenantController::class, 'deleteProduct'])->middleware(['auth', 'role:tenant'])->name('tenant.products.destroy');
Route::get('/tenant-media/{tenant}/{photo}', [TenantController::class, 'media'])->middleware('auth')->name('tenant.media');
Route::patch('/program/{program}/tenant/{tenant}/progress-reports/{report}/validate', [ProgressValidationController::class, 'update'])->middleware(['auth', 'role:super_admin'])->name('admin.progress-reports.validate');

require __DIR__.'/auth.php';
