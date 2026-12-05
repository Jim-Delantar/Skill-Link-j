<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\SkillController as AdminSkillController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\LearningRequestController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\SkillSessionController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\UserSkillController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Admins are sent to the admin panel, students see the normal dashboard.
Route::get('/dashboard', function () {
    if (auth()->user()->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }

    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Shared by admins and students.
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// STUDENT features only.
Route::middleware(['auth', 'role:student'])->group(function () {
    Route::get('/my-skills', [UserSkillController::class, 'index'])->name('my-skills.index');
    Route::post('/my-skills', [UserSkillController::class, 'store'])->name('my-skills.store');
    Route::delete('/my-skills/{userSkill}', [UserSkillController::class, 'destroy'])->name('my-skills.destroy');

    Route::get('/find-partners', [PartnerController::class, 'index'])->name('find-partners.index');

    Route::get('/students/{user}', [StudentController::class, 'show'])->name('students.show');

    Route::get('/requests', [LearningRequestController::class, 'index'])->name('requests.index');
    Route::post('/students/{user}/request', [LearningRequestController::class, 'store'])->name('requests.store');
    Route::patch('/requests/{learningRequest}', [LearningRequestController::class, 'respond'])->name('requests.respond');
    Route::patch('/requests/{learningRequest}/cancel', [LearningRequestController::class, 'cancel'])->name('requests.cancel');

    Route::get('/sessions', [SkillSessionController::class, 'index'])->name('sessions.index');
    Route::get('/requests/{learningRequest}/schedule', [SkillSessionController::class, 'create'])->name('sessions.create');
    Route::post('/requests/{learningRequest}/schedule', [SkillSessionController::class, 'store'])->name('sessions.store');
    Route::patch('/sessions/{skillSession}/complete', [SkillSessionController::class, 'complete'])->name('sessions.complete');
    Route::patch('/sessions/{skillSession}/cancel', [SkillSessionController::class, 'cancel'])->name('sessions.cancel');

    Route::get('/sessions/{skillSession}/rate', [RatingController::class, 'create'])->name('ratings.create');
    Route::post('/sessions/{skillSession}/rate', [RatingController::class, 'store'])->name('ratings.store');
});

// ADMIN features only.
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/students', [AdminUserController::class, 'index'])->name('users.index');
    Route::delete('/students/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

    Route::get('/skills', [AdminSkillController::class, 'index'])->name('skills.index');
    Route::post('/categories', [AdminSkillController::class, 'storeCategory'])->name('categories.store');
    Route::delete('/categories/{category}', [AdminSkillController::class, 'destroyCategory'])->name('categories.destroy');
    Route::post('/skills', [AdminSkillController::class, 'storeSkill'])->name('skills.store');
    Route::delete('/skills/{skill}', [AdminSkillController::class, 'destroySkill'])->name('skills.destroy');
});

require __DIR__.'/auth.php';
