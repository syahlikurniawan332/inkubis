<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LearningAssessmentController;
use App\Http\Controllers\Admin\LearningContentController;
use App\Http\Controllers\Admin\ManajemenProgramController;
use App\Http\Controllers\Admin\ManajemenUserController;
use App\Http\Controllers\Admin\PostIncubationController as AdminPostIncubationController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\FormPendaftaranController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LearningAssessmentAttemptController;
use App\Http\Controllers\LearningController;
use App\Http\Controllers\LearningLessonProgressController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PostIncubationReportController;
use App\Http\Controllers\TenantController;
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

Route::get('/kelola-user', [ManajemenUserController::class, 'index'])->middleware(['auth', 'role:super_admin'])->name('admin.kelola-user');
Route::patch('/kelola-user/{user}', [ManajemenUserController::class, 'update'])->middleware(['auth', 'role:super_admin'])->name('admin.users.update');
Route::put('/kelola-user/{user}/password', [ManajemenUserController::class, 'resetPassword'])->middleware(['auth', 'role:super_admin'])->name('admin.users.password');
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

Route::middleware(['auth', 'role:super_admin'])->prefix('pasca-inkubasi')->name('admin.post-incubation.')->group(function () {
    Route::get('/', [AdminPostIncubationController::class, 'index'])->name('index');
    Route::put('/transisi/{tenant}', [AdminPostIncubationController::class, 'scheduleTransition'])->name('transitions.schedule');
    Route::delete('/transisi/{tenant}', [AdminPostIncubationController::class, 'cancelTransition'])->name('transitions.cancel');
    Route::post('/periode', [AdminPostIncubationController::class, 'storePeriod'])->name('periods.store');
    Route::patch('/periode/{period}', [AdminPostIncubationController::class, 'updatePeriod'])->name('periods.update');
    Route::patch('/laporan/{report}/review', [AdminPostIncubationController::class, 'review'])->name('reports.review');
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

Route::middleware(['auth', 'role:tenant'])->prefix('laporan-pasca-inkubasi')->name('tenant.post-incubation.')->group(function () {
    Route::get('/', [PostIncubationReportController::class, 'index'])->name('index');
    Route::put('/periode/{period}', [PostIncubationReportController::class, 'save'])->name('reports.save');
    Route::post('/periode/{period}/kirim', [PostIncubationReportController::class, 'submit'])->name('reports.submit');
});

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

require __DIR__.'/auth.php';
