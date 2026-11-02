<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LearningContentController;
use App\Http\Controllers\Admin\ManajemenProgramController;
use App\Http\Controllers\Admin\ManajemenUserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\FormPendaftaranController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LearningController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Staff\DashboardStaffController;
use App\Http\Controllers\Staff\StaffProgramController;
use App\Http\Controllers\TenantController;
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

Route::get('/kelola-user', [ManajemenUserController::class, 'index'])->middleware(['auth', 'role:super_admin,admin'])->name('admin.kelola-user');
Route::patch('/kelola-user/{user}/update-role', [ManajemenUserController::class, 'updateRole'])->middleware(['auth', 'role:super_admin,admin'])->name('admin.updateRole');
Route::delete('/kelola-user/{user}/delete', [ManajemenUserController::class, 'destroy'])->middleware(['auth', 'role:super_admin,admin'])->name('admin.deleteUser');

Route::get('/kelola-program', [ManajemenProgramController::class, 'index'])->middleware(['auth', 'role:super_admin,admin'])->name('admin.kelola-program');
Route::post('/add-program', [ManajemenProgramController::class, 'add'])->middleware(['auth', 'role:super_admin,admin'])->name('admin.add-program');
Route::post('/pendaftaran-program', [ManajemenProgramController::class, 'addPendaftaran'])->middleware(['auth', 'role:super_admin,admin'])->name('admin.add-pendaftaran');
Route::put('/pendaftaran-program/{id}', [ManajemenProgramController::class, 'updatePendaftaran'])->middleware(['auth', 'role:super_admin,admin'])->name('admin.update-pendaftaran');
Route::patch('/update-program/{id}', [ManajemenProgramController::class, 'update'])->middleware(['auth', 'role:super_admin,admin'])->name('admin.update-program');
Route::delete('/delete-program/{id}', [ManajemenProgramController::class, 'destroy'])->middleware(['auth', 'role:super_admin,admin'])->name('admin.delete-program');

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

Route::get('/staff/program/{program}/tenant/{tenant}', [StaffProgramController::class, 'tenant'])->middleware(['auth', 'role:staff'])->name('staff.detail-tenant');
Route::patch('/staff/program/{program}/tenant/{tenant}', [StaffProgramController::class, 'updateTenant'])->middleware(['auth', 'role:staff'])->name('staff.tenant.update');
Route::get('/staff/program/{program}/stage/{stage}', [StaffProgramController::class, 'stage'])->middleware(['auth', 'role:staff'])->name('staff.detail-phase');

// Tenant Routes
Route::get('/tenant-dashboard', [TenantController::class, 'dashboard'])->middleware(['auth', 'role:tenant'])->name('tenant.dashboard');

Route::get('/tenant-profile', [TenantController::class, 'profile'])->middleware(['auth', 'role:tenant'])->name('tenant.profile');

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
