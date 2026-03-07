<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\SectionController;
use App\Http\Controllers\Admin\LessonController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\EnrollmentController;
use App\Http\Controllers\Admin\StatisticsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\OrderController as UserOrderController;

// Home Routes
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/courses', [HomeController::class, 'allCourses'])->name('courses.all');
Route::get('/free-courses', [HomeController::class, 'freeCourses'])->name('courses.free');
Route::get('/learning-path', function () {
    return view('learning-path');
})->name('learning-path');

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

Route::get('/course/{id}', [HomeController::class, 'show'])->name('course.show');
Route::get('/course/{id}/learn', [HomeController::class, 'learn'])->name('course.learn')->middleware('auth');
Route::post('/course/{id}/enroll', [HomeController::class, 'enroll'])->name('course.enroll')->middleware('auth');
Route::post('/lesson/mark-complete', [HomeController::class, 'markLessonComplete'])->name('lesson.mark-complete')->middleware('auth');

// Payment Routes
Route::middleware('auth')->group(function () {
    Route::post('/payment/create', [PaymentController::class, 'createPayment'])->name('payment.create');
});
Route::get('/payment/success', [PaymentController::class, 'paymentSuccess'])->name('payment.success');
Route::get('/payment/cancel', [PaymentController::class, 'paymentCancel'])->name('payment.cancel');
Route::post('/payment/webhook', [PaymentController::class, 'paymentWebhook'])->name('payment.webhook');

// Authentication Routes
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Profile Routes
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::put('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::get('/my-courses', [ProfileController::class, 'myCourses'])->name('profile.my-courses');
    
    // Order History
    Route::get('/orders/history', [UserOrderController::class, 'history'])->name('orders.history');
    Route::get('/orders/{order}/receipt', [UserOrderController::class, 'printReceipt'])->name('orders.receipt');
});

// Admin Routes
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Statistics
    Route::get('/statistics', [StatisticsController::class, 'index'])->name('statistics.index');

    // Courses Management
    Route::resource('courses', CourseController::class);

    // Sections Management
    Route::get('courses/{course}/sections/create', [SectionController::class, 'create'])->name('sections.create');
    Route::post('courses/{course}/sections', [SectionController::class, 'store'])->name('sections.store');
    Route::get('sections/{section}/edit', [SectionController::class, 'edit'])->name('sections.edit');
    Route::put('sections/{section}', [SectionController::class, 'update'])->name('sections.update');
    Route::delete('sections/{section}', [SectionController::class, 'destroy'])->name('sections.destroy');

    // Lessons Management
    Route::get('sections/{section}/lessons/create', [LessonController::class, 'create'])->name('lessons.create');
    Route::post('sections/{section}/lessons', [LessonController::class, 'store'])->name('lessons.store');
    Route::get('lessons/{lesson}/edit', [LessonController::class, 'edit'])->name('lessons.edit');
    Route::put('lessons/{lesson}', [LessonController::class, 'update'])->name('lessons.update');
    Route::delete('lessons/{lesson}', [LessonController::class, 'destroy'])->name('lessons.destroy');

    // Users Management
    Route::resource('users', UserController::class);

    // Orders Management
    Route::resource('orders', OrderController::class)->only(['index', 'show', 'destroy']);
    Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.updateStatus');

    // Enrollments Management
    Route::get('enrollments', [EnrollmentController::class, 'index'])->name('enrollments.index');
    Route::get('enrollments/create', [EnrollmentController::class, 'create'])->name('enrollments.create');
    Route::post('enrollments', [EnrollmentController::class, 'store'])->name('enrollments.store');
    Route::get('enrollments/{userId}/{courseId}', [EnrollmentController::class, 'show'])->name('enrollments.show');
    Route::delete('enrollments/{userId}/{courseId}', [EnrollmentController::class, 'destroy'])->name('enrollments.destroy');
});
