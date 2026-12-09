<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ScheduleExportController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;

// Public Routes
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/announcements/latest', [AnnouncementController::class, 'latest'])->name('announcements.latest');

// Bilingual Language Switcher (KM / EN)
Route::get('/lang/{locale}', function (string $locale) {
    if (in_array($locale, ['km', 'en'], true)) {
        Session::put('locale', $locale);
        App::setLocale($locale);
    }

    return back();
})->name('locale.switch');

// Auth Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('/register', [AuthController::class, 'register'])->name('register')->middleware('throttle:5,1');

    // Password Reset
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email')->middleware('throttle:5,1');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update')->middleware('throttle:5,1');
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/pending-approval', [AuthController::class, 'pendingApproval'])->name('pending.approval');
    Route::post('/change-password', [AuthController::class, 'changePassword'])->name('password.change')->middleware('throttle:5,1');

    // Route to proper role dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/schedules/print', [ScheduleExportController::class, 'print'])->name('schedules.print');

    // Student Routes
    Route::middleware('role:student')->prefix('student')->name('student.')->group(function () {
        Route::get('/dashboard', [StudentController::class, 'dashboard'])->name('dashboard');
        Route::put('/profile', [StudentController::class, 'updateProfile'])->name('profile.update');
    });

    // Teacher Routes
    Route::middleware('role:teacher')->prefix('teacher')->name('teacher.')->group(function () {
        Route::get('/dashboard', [TeacherController::class, 'dashboard'])->name('dashboard');
        Route::post('/announcements', [TeacherController::class, 'storeAnnouncement'])->name('announcements.store')->middleware('throttle:10,60');
        Route::delete('/announcements/{announcement}', [TeacherController::class, 'destroyAnnouncement'])->name('announcements.destroy');
        Route::put('/profile', [TeacherController::class, 'updateProfile'])->name('profile.update');
    });

    // Admin Routes
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

        // Departments
        Route::post('/departments', [AdminController::class, 'storeDepartment'])->name('departments.store');
        Route::put('/departments/{department}', [AdminController::class, 'updateDepartment'])->name('departments.update');
        Route::delete('/departments/{department}', [AdminController::class, 'deleteDepartment'])->name('departments.destroy');

        // Classes
        Route::post('/classes', [AdminController::class, 'storeClass'])->name('classes.store');
        Route::put('/classes/{class}', [AdminController::class, 'updateClass'])->name('classes.update');
        Route::delete('/classes/{class}', [AdminController::class, 'deleteClass'])->name('classes.destroy');

        // User Management (Teachers, Students & Status)
        Route::patch('/teachers/{user}/approve', [AdminController::class, 'approveTeacher'])->name('teachers.approve');
        Route::patch('/teachers/{user}/reject', [AdminController::class, 'rejectTeacher'])->name('teachers.reject');
        Route::patch('/users/{user}/status', [AdminController::class, 'toggleUserStatus'])->name('users.status');
        Route::delete('/users/{user}', [AdminController::class, 'deleteUser'])->name('users.destroy');
        Route::post('/teachers/{user}/classes', [AdminController::class, 'assignTeacherClasses'])->name('teachers.assign-classes');
        Route::post('/students/bulk-class-action', [AdminController::class, 'bulkStudentClassAction'])->name('students.bulk-class-action');
        Route::patch('/students/{user}/class', [AdminController::class, 'transferStudentClass'])->name('students.transfer-class');
        Route::get('/students/print', [AdminController::class, 'printStudents'])->name('students.print');
        Route::get('/students/export', [AdminController::class, 'exportStudentsCsv'])->name('students.export');

        // Academic Terms (Years & Semesters)
        Route::post('/academic-terms', [AdminController::class, 'storeAcademicTerm'])->name('academic-terms.store');
        Route::patch('/academic-terms/{academicTerm}/activate', [AdminController::class, 'activateAcademicTerm'])->name('academic-terms.activate');
        Route::delete('/academic-terms/{academicTerm}', [AdminController::class, 'deleteAcademicTerm'])->name('academic-terms.destroy');

        // Schedules
        Route::post('/schedules', [AdminController::class, 'storeSchedule'])->name('schedules.store');
        Route::put('/schedules/{schedule}', [AdminController::class, 'updateSchedule'])->name('schedules.update');
        Route::delete('/schedules/{schedule}', [AdminController::class, 'deleteSchedule'])->name('schedules.destroy');
        Route::get('/schedules/export', [ScheduleExportController::class, 'exportCsv'])->name('schedules.export');

        // Rooms
        Route::post('/rooms', [AdminController::class, 'storeRoom'])->name('rooms.store');
        Route::put('/rooms/{room}', [AdminController::class, 'updateRoom'])->name('rooms.update');
        Route::delete('/rooms/{room}', [AdminController::class, 'deleteRoom'])->name('rooms.destroy');

        // Announcements (with throttle: max 10 per hour as requested by governance)
        Route::post('/announcements', [AdminController::class, 'storeAnnouncement'])->name('announcements.store')->middleware('throttle:10,60');
        Route::put('/announcements/{announcement}', [AdminController::class, 'updateAnnouncement'])->name('announcements.update')->middleware('throttle:10,60');
        Route::delete('/announcements/{announcement}', [AdminController::class, 'deleteAnnouncement'])->name('announcements.destroy');
    });
});
