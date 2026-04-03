<?php

use App\Http\Controllers\Admin\AdminTuitionController;
use App\Http\Controllers\Admin\StatisticsController;
use App\Http\Controllers\Admin\Tuition\AuditLogsController;
use App\Http\Controllers\Admin\Tuition\AdminNotificationsController;
use App\Http\Controllers\Admin\Tuition\FeeNoticeDispatchesController;
use App\Http\Controllers\Admin\Tuition\ReportsController;
use App\Http\Controllers\Admin\Tuition\SettingsController;
use App\Http\Controllers\Admin\Tuition\StudentsController;
use App\Http\Controllers\Admin\Tuition\TransactionsController;
use App\Http\Controllers\Admin\Tuition\TuitionDashboardController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PreferenceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TuitionController;
use Illuminate\Support\Facades\Route;

// Home Routes
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/tra-cuu-nhanh', [HomeController::class, 'quickLookup'])->name('home.quick-lookup');
// Blog Routes
Route::get('/blog', function () {
    return view('blog.index');
})->name('blog.index');
Route::get('/blog/{id}', function ($id) {
    return view('blog.show', compact('id'));
})->name('blog.show');

// About Route
Route::get('/about', function () {
    return view('about');
})->name('about');

// Contact Route
Route::get('/contact', function () {
    return view('contact');
})->name('contact');

// Tuition Routes - Require Staff Auth or Student Portal Session
Route::middleware('portal.access')->group(function () {
    Route::get('/tra-cuu-hoc-phi', [TuitionController::class, 'lookup'])->name('tuition.lookup');
    Route::get('/tra-cuu-hoc-phi/xuat-excel', [TuitionController::class, 'exportLookupExcel'])->name('tuition.lookup.export');
    Route::post('/portal/switch-student/{student}', [TuitionController::class, 'switchStudent'])->name('portal.switch-student');
    Route::get('/dong-hoc-phi', [TuitionController::class, 'payment'])->name('tuition.payment');
    Route::post('/dong-hoc-phi/review', [TuitionController::class, 'reviewPayment'])->name('tuition.review');
    Route::post('/dong-hoc-phi/process', [TuitionController::class, 'processPayment'])->name('tuition.process');
    Route::get('/dong-hoc-phi/qr', [TuitionController::class, 'payosCheckout'])->name('tuition.payos.checkout');
    Route::get('/dong-hoc-phi/success/{id}', [TuitionController::class, 'success'])->name('tuition.success');

    // PayOS Payment Routes
    Route::post('/payos/create-payment', [TuitionController::class, 'createPayOSPayment'])->name('tuition.payos.create');
    Route::get('/payos/payment-status', [TuitionController::class, 'getPaymentStatus'])->name('tuition.payos.status');

    // Tuition History
    Route::get('/lich-su-dong-hoc-phi', [TuitionController::class, 'history'])->name('tuition.history');
    Route::get('/bien-lai/giao-dich/{transactionId}', [TuitionController::class, 'printTransactionReceipt'])->name('tuition.receipt.transaction');
    Route::get('/bien-lai/{id}', [TuitionController::class, 'printReceipt'])->name('tuition.receipt');
});

Route::post('/payos/webhook', [TuitionController::class, 'payOSWebhook'])->name('tuition.payos.webhook');
Route::get('/payos/return', [TuitionController::class, 'payOSReturn'])->name('tuition.payos.return');
Route::get('/payos/success/{id}', [TuitionController::class, 'publicSuccess'])
    ->middleware('signed')
    ->name('tuition.success.public');
Route::get('/payos/history/{id}', [TuitionController::class, 'publicHistory'])
    ->middleware('signed')
    ->name('tuition.history.public');
Route::get('/payos/receipt/{id}', [TuitionController::class, 'publicReceipt'])
    ->middleware('signed')
    ->name('tuition.receipt.public');
Route::get('/payos/receipt-transaction/{transactionId}', [TuitionController::class, 'publicTransactionReceipt'])
    ->middleware('signed')
    ->name('tuition.receipt.transaction.public');
Route::get('/phieu-hoc-phi/{id}', [AdminTuitionController::class, 'publicStudentFeeNotice'])
    ->middleware('signed:relative')
    ->name('tuition.student-fees.notice.public');

// Authentication Routes
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
Route::redirect('/register', '/login');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::post('/preferences', [PreferenceController::class, 'update'])->name('preferences.update');

// Profile Routes
Route::middleware('portal.access')->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::put('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
});

Route::middleware('auth:web')->group(function () {
    Route::put('/profile', [ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::post('/profile/update/email-code', [ProfileController::class, 'sendProfileUpdateVerificationCode'])->name('profile.update.code.send');
    Route::post('/profile/password/email-code', [ProfileController::class, 'sendPasswordVerificationCode'])->name('profile.password.code.send');
});

// Admin Routes
Route::prefix('admin')->name('admin.')->middleware('auth:web')->group(function () {
    Route::middleware('role:admin,accountant')->group(function () {
        Route::get('/', fn () => redirect()->route('admin.tuition.dashboard'))->name('dashboard');

        Route::redirect('tuition', 'tuition-module')
            ->name('tuition.redirect');

        Route::prefix('tuition-module')->name('tuition.')->group(function () {
            Route::get('/', [TuitionDashboardController::class, 'index'])->name('dashboard');
            Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');
            Route::get('/reports/export-fee-notices', [ReportsController::class, 'exportFeeNotices'])->name('reports.export-fee-notices');
            Route::get('/audit-logs', [AuditLogsController::class, 'index'])->name('audit-logs.index');
            Route::get('/fee-notice-dispatches', [FeeNoticeDispatchesController::class, 'index'])->name('fee-notice-dispatches.index');
            Route::post('/fee-notice-dispatches/{dispatch}/retry', [FeeNoticeDispatchesController::class, 'retry'])->name('fee-notice-dispatches.retry');
            Route::post('/fee-notice-dispatches/retry-bulk', [FeeNoticeDispatchesController::class, 'retryBulk'])->name('fee-notice-dispatches.retry-bulk');

            Route::get('/notifications/menu', [AdminNotificationsController::class, 'menu'])->name('notifications.menu');
            Route::get('/notifications/poll', [AdminNotificationsController::class, 'poll'])->name('notifications.poll');
            Route::post('/notifications/{notification}/read', [AdminNotificationsController::class, 'markAsRead'])->name('notifications.mark-read');
            Route::post('/notifications/read-all', [AdminNotificationsController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
            Route::get('/students', [StudentsController::class, 'index'])->name('students.index');
            Route::get('/students/modal/create', [StudentsController::class, 'createModal'])->name('students.modal.create');
            Route::get('/students/modal/import', [StudentsController::class, 'importModal'])->name('students.modal.import');
            Route::post('/students', [StudentsController::class, 'store'])->name('students.store');
            Route::post('/students/import', [StudentsController::class, 'import'])->name('students.import');
            Route::get('/students/import-template', [StudentsController::class, 'exportImportTemplate'])->name('students.import-template');
            Route::get('/students/export', [StudentsController::class, 'export'])->name('students.export');
            Route::get('/students/export-parent-email-worklist', [StudentsController::class, 'exportParentEmailWorklist'])->name('students.export-parent-email-worklist');
            Route::post('/students/import-parent-emails', [StudentsController::class, 'importParentEmails'])->name('students.import-parent-emails');
            Route::get('/students/{id}', [StudentsController::class, 'show'])->name('students.show');
            Route::put('/students/{id}', [StudentsController::class, 'update'])->name('students.update');
            Route::delete('/students/{id}', [StudentsController::class, 'destroy'])->name('students.destroy');

            Route::get('/transactions', [TransactionsController::class, 'index'])->name('transactions.index');
            Route::get('/transactions/suggestions', [TransactionsController::class, 'suggestions'])->name('transactions.suggestions');
            Route::get('/transactions/{id}', [TransactionsController::class, 'show'])->name('transactions.show');
            Route::post('/transactions/{id}/update-status', [TransactionsController::class, 'updateStatus'])->name('transactions.update-status');
            Route::delete('/transactions/{id}', [TransactionsController::class, 'destroy'])->name('transactions.destroy');
        });
        Route::get('tuition/fee-collections', [AdminTuitionController::class, 'feeCollectionsIndex'])->name('tuition.fee-collections.index');
        Route::get('tuition/fee-collections/student-suggestions', [AdminTuitionController::class, 'feeCollectionStudentSuggestions'])->name('tuition.fee-collections.student-suggestions');
        Route::post('tuition/fee-collections', [AdminTuitionController::class, 'feeCollectionsStore'])->name('tuition.fee-collections.store');
        Route::post('tuition/fee-collections/bulk', [AdminTuitionController::class, 'feeCollectionsBulkStore'])->name('tuition.fee-collections.bulk-store');
        Route::put('tuition/fee-collections/{id}', [AdminTuitionController::class, 'feeCollectionsUpdate'])->name('tuition.fee-collections.update');
        Route::patch('tuition/fee-collections/{id}/toggle-active', [AdminTuitionController::class, 'feeCollectionsToggleActive'])->name('tuition.fee-collections.toggle-active');
        Route::delete('tuition/fee-collections/{id}', [AdminTuitionController::class, 'feeCollectionsDestroy'])->middleware('role:admin')->name('tuition.fee-collections.destroy');
        Route::post('tuition/fee-collections/generate', [AdminTuitionController::class, 'generateStudentFees'])->name('tuition.fee-collections.generate');

        Route::get('tuition/student-fees', [AdminTuitionController::class, 'studentFeesIndex'])->name('tuition.student-fees.index');
        Route::get('tuition/student-fees/students/{student}/details', [AdminTuitionController::class, 'studentFeeGroupDetails'])->name('tuition.student-fees.group-details');
        Route::get('tuition/student-fees/{id}/notice', [AdminTuitionController::class, 'studentFeeNotice'])->name('tuition.student-fees.notice');
        Route::post('tuition/student-fees/{id}/adjustments', [AdminTuitionController::class, 'studentFeeAdjustmentsStore'])->name('tuition.student-fees.adjustments.store');
        Route::post('tuition/student-fees/{id}/credit-transfers', [AdminTuitionController::class, 'studentFeeCreditTransfersStore'])->name('tuition.student-fees.credit-transfers.store');
        Route::put('tuition/student-fees/{id}', [AdminTuitionController::class, 'studentFeesUpdate'])->name('tuition.student-fees.update');
        Route::delete('tuition/student-fees/{id}', [AdminTuitionController::class, 'studentFeesDestroy'])->name('tuition.student-fees.destroy');
        Route::post('tuition/student-fees/{id}/send-email', [AdminTuitionController::class, 'sendFeeNoticeEmail'])->name('tuition.student-fees.send-email');
        Route::post('tuition/student-fees/send-bulk-email', [AdminTuitionController::class, 'sendBulkFeeNoticeEmail'])->name('tuition.student-fees.send-bulk-email');

        Route::get('tuition/payments', [AdminTuitionController::class, 'paymentsIndex'])->name('tuition.payments.index');
        Route::get('tuition/payments/{id}', [AdminTuitionController::class, 'paymentsShow'])->name('tuition.payments.show');
        Route::post('tuition/payments/{id}/refund', [AdminTuitionController::class, 'paymentsRefund'])->name('tuition.payments.refund');
        Route::delete('tuition/payments/{id}', [AdminTuitionController::class, 'paymentsDestroy'])->name('tuition.payments.destroy');
        Route::post('tuition/payments/record', [AdminTuitionController::class, 'recordPayment'])->name('tuition.payments.record');
        Route::post('tuition/payments/record-student-batch', [AdminTuitionController::class, 'recordStudentBatchPayment'])->name('tuition.payments.record-student-batch');

        Route::get('tuition/receipts', [AdminTuitionController::class, 'receiptsIndex'])->name('tuition.receipts.index');
        Route::get('tuition/receipts/{id}', [AdminTuitionController::class, 'receiptsShow'])->name('tuition.receipts.show');
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/statistics', [StatisticsController::class, 'index'])->name('statistics.index');
        Route::resource('users', UserController::class)->except(['show']);

        Route::prefix('tuition-module')->name('tuition.')->group(function () {
            Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
            Route::post('/settings/payos', [SettingsController::class, 'updatePayOS'])->name('settings.payos.update');
            Route::post('/settings/run-backup', [SettingsController::class, 'runBackup'])->name('settings.backup.run');
            Route::get('/settings/backups/{filename}', [SettingsController::class, 'downloadBackup'])->name('settings.backup.download');
            Route::post('/settings/run-operations-health-check', [SettingsController::class, 'runOperationsHealthCheck'])->name('settings.operations-health.run');
            Route::post('/settings/maintenance', [SettingsController::class, 'updateMaintenance'])->name('settings.maintenance.update');
            Route::post('/settings/reminder-template', [SettingsController::class, 'updateReminderTemplate'])->name('settings.reminder-template.update');
            Route::get('/settings/payos/test', [SettingsController::class, 'testPayOSConnection'])->name('settings.payos.test');
        });
    });
});
