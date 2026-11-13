<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LearningContentController;
use App\Http\Controllers\Admin\ManajemenProgramController;
use App\Http\Controllers\Admin\ManajemenUserController;
use App\Http\Controllers\Admin\SelectionController as AdminSelectionController;
use App\Http\Controllers\Admin\MonitoringController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\FormPendaftaranController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LearningController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Staff\DashboardStaffController;
use App\Http\Controllers\Staff\MentoringNoteController;
use App\Http\Controllers\Staff\ProgressValidationController;
use App\Http\Controllers\Staff\SelectionController as StaffSelectionController;
use App\Http\Controllers\Staff\StaffProgramController;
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

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/materi-inkubasi/{stage}', [LearningController::class, 'show'])->name('learning.show');
});

// Admin Routes
Route::get('/admin-dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'role:super_admin,admin'])->name('admin.dashboard');
Route::get('/monitoring-tenant', [MonitoringController::class, 'index'])->middleware(['auth', 'role:super_admin,admin'])->name('admin.monitoring.index');
Route::post('/monitoring-tenant/{program}/indicators', [MonitoringController::class, 'storeIndicator'])->middleware(['auth', 'role:super_admin,admin'])->name('admin.monitoring.indicators.store');
Route::patch('/monitoring-tenant/{program}/indicators/{indicator}', [MonitoringController::class, 'updateIndicator'])->middleware(['auth', 'role:super_admin,admin'])->name('admin.monitoring.indicators.update');
Route::delete('/monitoring-tenant/{program}/indicators/{indicator}', [MonitoringController::class, 'destroyIndicator'])->middleware(['auth', 'role:super_admin,admin'])->name('admin.monitoring.indicators.destroy');

Route::get('/kelola-user', [ManajemenUserController::class, 'index'])->middleware(['auth', 'role:super_admin'])->name('admin.kelola-user');
Route::post('/kelola-user', [ManajemenUserController::class, 'store'])->middleware(['auth', 'role:super_admin'])->name('admin.users.store');
Route::patch('/kelola-user/{user}/update-role', [ManajemenUserController::class, 'updateRole'])->middleware(['auth', 'role:super_admin'])->name('admin.updateRole');
Route::delete('/kelola-user/{user}/delete', [ManajemenUserController::class, 'destroy'])->middleware(['auth', 'role:super_admin'])->name('admin.deleteUser');

Route::get('/kelola-program', [ManajemenProgramController::class, 'index'])->middleware(['auth', 'role:super_admin,admin'])->name('admin.kelola-program');
Route::post('/add-program', [ManajemenProgramController::class, 'add'])->middleware(['auth', 'role:super_admin,admin'])->name('admin.add-program');
Route::post('/pendaftaran-program', [ManajemenProgramController::class, 'addPendaftaran'])->middleware(['auth', 'role:super_admin,admin'])->name('admin.add-pendaftaran');
Route::put('/pendaftaran-program/{id}', [ManajemenProgramController::class, 'updatePendaftaran'])->middleware(['auth', 'role:super_admin,admin'])->name('admin.update-pendaftaran');
Route::patch('/update-program/{id}', [ManajemenProgramController::class, 'update'])->middleware(['auth', 'role:super_admin,admin'])->name('admin.update-program');
Route::patch('/kelola-program/{program}/staff', [ManajemenProgramController::class, 'updateStaff'])->middleware(['auth', 'role:super_admin,admin'])->name('admin.program.staff.update');
Route::delete('/delete-program/{id}', [ManajemenProgramController::class, 'destroy'])->middleware(['auth', 'role:super_admin,admin'])->name('admin.delete-program');
Route::middleware(['auth', 'role:super_admin,admin'])->prefix('kelola-program/{program}/seleksi')->name('admin.selection.')->group(function () {
    Route::get('/', [AdminSelectionController::class, 'index'])->name('index');
    Route::post('/criteria', [AdminSelectionController::class, 'storeCriterion'])->name('criteria.store');
    Route::patch('/criteria/{criterion}', [AdminSelectionController::class, 'updateCriterion'])->name('criteria.update');
    Route::delete('/criteria/{criterion}', [AdminSelectionController::class, 'destroyCriterion'])->name('criteria.destroy');
    Route::patch('/registrations/{registration}/assessors', [AdminSelectionController::class, 'assignAssessors'])->name('assessors.update');
});

Route::middleware(['auth', 'role:super_admin,admin'])->prefix('kelola-materi')->name('admin.learning.')->group(function () {
    Route::get('/', [LearningContentController::class, 'index'])->name('index');
    Route::post('/klasikal', [LearningContentController::class, 'storeClassical'])->name('classicals.store');
    Route::patch('/klasikal/{classical}', [LearningContentController::class, 'updateClassical'])->name('classicals.update');
    Route::patch('/klasikal/{classical}/urutan', [LearningContentController::class, 'moveClassical'])->name('classicals.move');
    Route::delete('/klasikal/{classical}', [LearningContentController::class, 'destroyClassical'])->name('classicals.destroy');
    Route::post('/materi', [LearningContentController::class, 'storeMaterial'])->name('materials.store');
    Route::patch('/materi/{material}', [LearningContentController::class, 'updateMaterial'])->name('materials.update');
    Route::patch('/materi/{material}/urutan', [LearningContentController::class, 'moveMaterial'])->name('materials.move');
    Route::delete('/materi/{material}', [LearningContentController::class, 'destroyMaterial'])->name('materials.destroy');
    Route::post('/submateri', [LearningContentController::class, 'storeSubmaterial'])->name('submaterials.store');
    Route::patch('/submateri/{submaterial}', [LearningContentController::class, 'updateSubmaterial'])->name('submaterials.update');
    Route::patch('/submateri/{submaterial}/urutan', [LearningContentController::class, 'moveSubmaterial'])->name('submaterials.move');
    Route::delete('/submateri/{submaterial}', [LearningContentController::class, 'destroySubmaterial'])->name('submaterials.destroy');
});

// Staff Routes
Route::get('/staff-dashboard', [DashboardStaffController::class, 'index'])->middleware(['auth', 'role:staff'])->name('staff.dashboard');

Route::get('/staff/program/{id}', [StaffProgramController::class, 'index'])->middleware(['auth', 'role:staff'])->name('staff.program');
Route::middleware(['auth', 'role:staff'])->prefix('staff/program/{program}/seleksi')->name('staff.selection.')->group(function () {
    Route::get('/', [StaffSelectionController::class, 'index'])->name('index');
    Route::get('/registrations/{registration}', [StaffSelectionController::class, 'edit'])->name('edit');
    Route::put('/registrations/{registration}', [StaffSelectionController::class, 'submit'])->name('submit');
});

Route::get('/staff/program/{program}/tenant/{tenant}', [StaffProgramController::class, 'tenant'])->middleware(['auth', 'role:staff'])->name('staff.detail-tenant');
Route::patch('/staff/program/{program}/tenant/{tenant}', [StaffProgramController::class, 'updateTenant'])->middleware(['auth', 'role:staff'])->name('staff.tenant.update');
Route::post('/staff/program/{program}/tenant/{tenant}/mentoring-notes', [MentoringNoteController::class, 'store'])->middleware(['auth', 'role:staff'])->name('staff.mentoring-notes.store');
Route::patch('/staff/program/{program}/tenant/{tenant}/mentoring-notes/{note}', [MentoringNoteController::class, 'update'])->middleware(['auth', 'role:staff'])->name('staff.mentoring-notes.update');
Route::delete('/staff/program/{program}/tenant/{tenant}/mentoring-notes/{note}', [MentoringNoteController::class, 'destroy'])->middleware(['auth', 'role:staff'])->name('staff.mentoring-notes.destroy');
Route::patch('/staff/program/{program}/tenant/{tenant}/progress-reports/{report}/validate', [ProgressValidationController::class, 'update'])->middleware(['auth', 'role:staff'])->name('staff.progress-reports.validate');
Route::get('/staff/program/{program}/stage/{stage}', [StaffProgramController::class, 'stage'])->middleware(['auth', 'role:staff'])->name('staff.detail-phase');

// Tenant Routes
Route::get('/tenant-dashboard', [TenantController::class, 'dashboard'])->middleware(['auth', 'role:tenant'])->name('tenant.dashboard');

Route::get('/tenant-profile', [TenantController::class, 'profile'])->middleware(['auth', 'role:tenant'])->name('tenant.profile');
Route::get('/tenant-reports', [TenantProgressReportController::class, 'index'])->middleware(['auth', 'role:tenant'])->name('tenant.progress.index');
Route::post('/tenant-reports', [TenantProgressReportController::class, 'store'])->middleware(['auth', 'role:tenant'])->name('tenant.progress.store');
Route::post('/tenant-reports/{report}/submit', [TenantProgressReportController::class, 'submit'])->middleware(['auth', 'role:tenant'])->name('tenant.progress.submit');
Route::post('/tenant-reports/{report}/evidences', [TenantProgressReportController::class, 'uploadEvidence'])->middleware(['auth', 'role:tenant'])->name('tenant.progress.evidences.store');
Route::get('/tenant-report-evidences/{evidence}/file', [TenantProgressReportController::class, 'evidenceFile'])->middleware('auth')->name('tenant.progress.evidences.file');
Route::delete('/tenant-report-evidences/{evidence}', [TenantProgressReportController::class, 'deleteEvidence'])->middleware(['auth', 'role:tenant'])->name('tenant.progress.evidences.destroy');

Route::get('/tenant-profile/regions/{level}', [TenantController::class, 'regionOptions'])->middleware(['auth', 'role:tenant'])->name('tenant.regions');

Route::patch('/tenant-profile', [TenantController::class, 'update'])->middleware(['auth', 'role:tenant'])->name('tenant.profile.update');

Route::patch('/registrations/{registration}/decision', [\App\Http\Controllers\Admin\PendaftaranController::class, 'decide'])->middleware(['auth', 'role:admin,super_admin'])->name('admin.registration.decide');
Route::get('/registrations/{registration}/file', [\App\Http\Controllers\Admin\PendaftaranController::class, 'download'])->middleware('auth')->name('registration.file');
Route::post('/documents', [\App\Http\Controllers\DocumentController::class, 'store'])->middleware('auth')->name('documents.store');
Route::get('/documents/{document}/file', [\App\Http\Controllers\DocumentController::class, 'file'])->middleware('auth')->name('documents.file');
Route::patch('/documents/{document}/validate', [\App\Http\Controllers\DocumentController::class, 'validateDocument'])->middleware(['auth', 'role:staff'])->name('documents.validate');
Route::delete('/documents/{document}', [\App\Http\Controllers\DocumentController::class, 'destroy'])->middleware('auth')->name('documents.destroy');
Route::post('/tenant-profile/products', [TenantController::class, 'addProducts'])->middleware(['auth', 'role:tenant'])->name('tenant.products.store');
Route::patch('/tenant-profile/products/{photo}', [TenantController::class, 'updateProduct'])->middleware(['auth', 'role:tenant'])->name('tenant.products.update');
Route::delete('/tenant-profile/products/{photo}', [TenantController::class, 'deleteProduct'])->middleware(['auth', 'role:tenant'])->name('tenant.products.destroy');
Route::get('/tenant-media/{tenant}/{photo}', [TenantController::class, 'media'])->middleware('auth')->name('tenant.media');

require __DIR__.'/auth.php';
