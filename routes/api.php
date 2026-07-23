<?php

use App\Http\Controllers\Api\V1\Account\DeviceTokenController;
use App\Http\Controllers\Api\V1\Account\ProfileController;
use App\Http\Controllers\Api\V1\Ai\SearchController;
use App\Http\Controllers\Api\V1\Ai\SearchHistoryController;
use App\Http\Controllers\Api\V1\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Api\V1\Auth\EmailVerificationController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\Backup\BackupPolicyController;
use App\Http\Controllers\Api\V1\Backup\BackupSessionController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\Files\FileController;
use App\Http\Controllers\Api\V1\Files\FileIndexController;
use App\Http\Controllers\Api\V1\Files\FileUploadController;
use App\Http\Controllers\Api\V1\Files\FileVersionController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\RecommendationController;
use App\Http\Controllers\Api\V1\StorageController;
use App\Http\Controllers\Api\V1\SystemController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // System (public)
    Route::get('/health', [SystemController::class, 'health'])->name('api.v1.health');
    Route::get('/capabilities', [SystemController::class, 'capabilities'])
        ->name('api.v1.capabilities');

    // Authentication (public), each sensitive endpoint rate-limited separately.
    Route::prefix('auth')->name('api.v1.auth.')->group(function (): void {
        Route::post('/register', [RegisterController::class, 'store'])
            ->middleware('throttle:auth-register')->name('register');
        Route::post('/login', [AuthenticatedSessionController::class, 'store'])
            ->middleware('throttle:auth-login')->name('login');
        Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
            ->middleware('throttle:auth-forgot')->name('forgot-password');
        Route::post('/reset-password', [PasswordResetController::class, 'reset'])
            ->middleware('throttle:auth-reset')->name('reset-password');
    });

    Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
        Route::get('/auth-check', [SystemController::class, 'authCheck'])
            ->name('api.v1.auth-check');

        // Authenticated authentication/session actions.
        Route::prefix('auth')->name('api.v1.auth.')->group(function (): void {
            Route::post('/email/verification-notification', [EmailVerificationController::class, 'notify'])
                ->name('email.verify.send');
            Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
            Route::post('/logout-all', [AuthenticatedSessionController::class, 'destroyAll'])->name('logout-all');
        });

        // Account.
        Route::get('/me', [ProfileController::class, 'show'])->name('api.v1.me.show');
        Route::patch('/me', [ProfileController::class, 'update'])->name('api.v1.me.update');
        Route::patch('/me/password', [ProfileController::class, 'updatePassword'])->name('api.v1.me.password');
        Route::delete('/me', [ProfileController::class, 'destroy'])->name('api.v1.me.destroy');

        // Device tokens.
        Route::get('/me/devices', [DeviceTokenController::class, 'index'])->name('api.v1.me.devices.index');
        Route::delete('/me/devices/{tokenId}', [DeviceTokenController::class, 'destroy'])
            ->whereNumber('tokenId')->name('api.v1.me.devices.destroy');

        // Backup policy (one per user).
        Route::get('/backup-policy', [BackupPolicyController::class, 'show'])->name('api.v1.backup-policy.show');
        Route::put('/backup-policy', [BackupPolicyController::class, 'update'])->name('api.v1.backup-policy.update');

        // Backup sessions.
        Route::prefix('backup-sessions')->name('api.v1.backup-sessions.')->group(function (): void {
            Route::post('/', [BackupSessionController::class, 'store'])->name('store');
            Route::get('/', [BackupSessionController::class, 'index'])->name('index');
            Route::get('/{session}', [BackupSessionController::class, 'show'])->name('show');
            Route::post('/{session}/complete', [BackupSessionController::class, 'complete'])->name('complete');
            Route::post('/{session}/cancel', [BackupSessionController::class, 'cancel'])->name('cancel');
            Route::post('/{session}/retry', [BackupSessionController::class, 'retry'])->name('retry');

            // Multipart upload: create a logical file or a new immutable version.
            Route::post('/{session}/files', [FileUploadController::class, 'store'])
                ->middleware('throttle:file-upload')->name('files.store');
        });

        // Files, trash, and download.
        Route::prefix('files')->name('api.v1.files.')->group(function (): void {
            Route::get('/', [FileController::class, 'index'])->name('index');
            Route::get('/{file}', [FileController::class, 'show'])->name('show');
            Route::patch('/{file}', [FileController::class, 'update'])->name('update');
            Route::delete('/{file}', [FileController::class, 'destroy'])->name('destroy');
            Route::post('/{file}/restore', [FileController::class, 'restore'])->name('restore');
            Route::delete('/{file}/purge', [FileController::class, 'purge'])->name('purge');
            Route::get('/{file}/download', [FileController::class, 'download'])->name('download');

            // AI indexing.
            Route::get('/{file}/index-status', [FileIndexController::class, 'status'])->name('index-status');
            Route::post('/{file}/reindex', [FileIndexController::class, 'reindex'])
                ->middleware('throttle:ai-reindex')->name('reindex');
            Route::delete('/{file}/index', [FileIndexController::class, 'destroy'])->name('index.destroy');

            // File versions.
            Route::get('/{file}/versions', [FileVersionController::class, 'index'])->name('versions.index');
            Route::get('/{file}/versions/{version}', [FileVersionController::class, 'show'])->name('versions.show');
            Route::get('/{file}/versions/{version}/download', [FileVersionController::class, 'download'])->name('versions.download');
            Route::post('/{file}/versions/{version}/restore', [FileVersionController::class, 'restore'])->name('versions.restore');
            Route::delete('/{file}/versions/{version}', [FileVersionController::class, 'destroy'])->name('versions.destroy');
        });

        // AI search.
        Route::prefix('ai')->name('api.v1.ai.')->group(function (): void {
            Route::post('/search', [SearchController::class, 'search'])
                ->middleware('throttle:ai-search')->name('search');
            Route::get('/search-history', [SearchHistoryController::class, 'index'])->name('search-history.index');
            Route::delete('/search-history', [SearchHistoryController::class, 'clear'])->name('search-history.clear');
            Route::delete('/search-history/{search}', [SearchHistoryController::class, 'destroy'])->name('search-history.destroy');
        });

        // Dashboard, storage, and recommendations.
        Route::get('/dashboard', DashboardController::class)->name('api.v1.dashboard');
        Route::get('/storage', StorageController::class)->name('api.v1.storage');
        Route::get('/recommendations', RecommendationController::class)->name('api.v1.recommendations');

        // Notifications.
        Route::prefix('notifications')->name('api.v1.notifications.')->group(function (): void {
            Route::get('/', [NotificationController::class, 'index'])->name('index');
            Route::post('/mark-all-read', [NotificationController::class, 'markAllRead'])->name('mark-all-read');
            Route::patch('/{notification}', [NotificationController::class, 'update'])->name('update');
            Route::delete('/{notification}', [NotificationController::class, 'destroy'])->name('destroy');
        });
    });
});
