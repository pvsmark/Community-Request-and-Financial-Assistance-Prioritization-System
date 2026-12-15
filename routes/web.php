<?php

use App\Http\Controllers\AdminApplicationController;
use App\Http\Controllers\AiPriorityController;
use App\Http\Controllers\AiModelManagementController;
use App\Http\Controllers\AiSandboxController;
use App\Http\Controllers\AllotmentController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BeneficiaryApplicationController;
use App\Http\Controllers\BeneficiaryController;
use App\Http\Controllers\BeneficiaryDashboardController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DistributionController;
use App\Http\Controllers\MasterListController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('public.home');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::get('/beneficiary-application', [BeneficiaryApplicationController::class, 'create'])->name('beneficiary.application.create');
Route::post('/beneficiary-application', [BeneficiaryApplicationController::class, 'store'])->name('beneficiary.application.store');
Route::get('/beneficiary-application/success', [BeneficiaryApplicationController::class, 'success'])->name('beneficiary.application.success');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/redirect-after-login', function () {
        return auth()->user()->role?->name === 'Beneficiary'
            ? redirect()->route('beneficiary.dashboard')
            : redirect()->route('dashboard');
    })->name('redirect.after.login');
});

Route::middleware(['auth', 'role:Admin,Staff'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

    Route::get('/applications', [AdminApplicationController::class, 'index'])->name('applications.index');
    Route::get('/applications/{application}', [AdminApplicationController::class, 'show'])->name('applications.show');
    Route::get('/applications/{application}/document', [AdminApplicationController::class, 'document'])->name('applications.document');
    Route::post('/applications/{application}/approve', [AdminApplicationController::class, 'approve'])->name('applications.approve');
    Route::post('/applications/{application}/reject', [AdminApplicationController::class, 'reject'])->name('applications.reject');
    Route::post('/applications/{application}/ai-recommend', [AiPriorityController::class, 'recommend'])->name('applications.ai-recommend');
    Route::post('/applications/{application}/priority-review', [AiPriorityController::class, 'review'])->name('applications.priority-review');

    Route::resource('master-list', MasterListController::class)->parameters(['master-list' => 'masterList']);
    Route::post('/allotments/{allotment}/beneficiaries', [AllotmentController::class, 'addBeneficiaries'])->name('allotments.beneficiaries.add');
    Route::resource('allotments', AllotmentController::class);
    Route::resource('beneficiaries', BeneficiaryController::class);
    Route::get('/distributions/allotments/{allotment}/release', [DistributionController::class, 'releaseWorkspace'])->name('distributions.release.view');
    Route::get('/distributions/allotments/{allotment}/scan', [DistributionController::class, 'scan'])->name('distributions.scan');
    Route::post('/distributions/{distribution}/release', [DistributionController::class, 'release'])->name('distributions.release');
    Route::get('/distributions/report/print', [DistributionController::class, 'report'])->name('distributions.report');
    Route::resource('distributions', DistributionController::class);
});

Route::middleware(['auth', 'role:Admin'])->group(function () {
    Route::get('/ai/models', [AiModelManagementController::class, 'index'])->name('ai.models.index');
    Route::post('/ai/models/research/prepare', [AiSandboxController::class, 'prepare'])->name('ai.research.prepare');
    Route::post('/ai/models/research/predict', [AiSandboxController::class, 'predict'])->name('ai.research.predict');
    Route::post('/ai/models/{model}/research/authorize', [AiSandboxController::class, 'authorize'])->name('ai.research.authorize');
    Route::post('/ai/models/{model}/research/pause', [AiSandboxController::class, 'pause'])->name('ai.research.pause');
    Route::post('/ai/models/{model}/activate', [AiModelManagementController::class, 'activate'])->name('ai.models.activate');
    Route::post('/ai/models/{model}/deactivate', [AiModelManagementController::class, 'deactivate'])->name('ai.models.deactivate');
    Route::post('/applications/{application}/priority-review/{review}/verify', [AiPriorityController::class, 'verify'])
        ->name('applications.priority-review.verify');
    Route::resource('users', UserController::class);
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingsController::class, 'store'])->name('settings.store');
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit.logs.index');
    Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
    Route::post('/backups/generate', [BackupController::class, 'generate'])->name('backups.generate');
    Route::get('/backups/{backup}/download', [BackupController::class, 'download'])->name('backups.download');
    Route::delete('/backups/{backup}', [BackupController::class, 'destroy'])->name('backups.destroy');
});

Route::middleware(['auth', 'role:Beneficiary'])->group(function () {
    Route::get('/beneficiary/dashboard', [BeneficiaryDashboardController::class, 'index'])->name('beneficiary.dashboard');
    Route::get('/beneficiary/application-status', [BeneficiaryDashboardController::class, 'applicationStatus'])->name('beneficiary.application.status');
    Route::get('/beneficiary/assistance-history', [BeneficiaryDashboardController::class, 'assistanceHistory'])->name('beneficiary.assistance.history');
    Route::get('/beneficiary/release-status', [BeneficiaryDashboardController::class, 'releaseStatus'])->name('beneficiary.release.status');
    Route::get('/beneficiary/notifications', [BeneficiaryDashboardController::class, 'notifications'])->name('beneficiary.notifications');
    Route::get('/beneficiary/profile', [BeneficiaryDashboardController::class, 'profile'])->name('beneficiary.profile');
});
