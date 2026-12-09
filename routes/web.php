<?php

use App\Http\Controllers\Admin\CredentialController as AdminCredentialController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\GroupSessionController as AdminGroupSessionController;
use App\Http\Controllers\Admin\RatingController as AdminRatingController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SkillController as AdminSkillController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\CredentialController;
use App\Http\Controllers\GroupSessionController;
use App\Http\Controllers\LearningRequestController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SessionMaterialController;
use App\Http\Controllers\SkillSessionController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudyGroupController;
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

    // Notifications (bell icon), for students and admins.
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{id}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Session material files: only the mentor, students who joined, and admins.
    Route::get('/materials/{material}/file', [SessionMaterialController::class, 'file'])->name('materials.file');

    // Credential files: the controller checks who may see each one.
    Route::get('/credentials/{credential}/file', [CredentialController::class, 'file'])->name('credentials.file');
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

    // Study groups (one group per category) and group study sessions.
    Route::get('/groups', [StudyGroupController::class, 'index'])->name('groups.index');
    Route::get('/groups/{category}', [StudyGroupController::class, 'show'])->name('groups.show');
    Route::get('/groups/{category}/sessions/create', [GroupSessionController::class, 'create'])->name('group-sessions.create');
    Route::post('/groups/{category}/sessions', [GroupSessionController::class, 'store'])->name('group-sessions.store');

    Route::get('/group-sessions/{groupSession}', [GroupSessionController::class, 'show'])->name('group-sessions.show');
    Route::post('/group-sessions/{groupSession}/materials', [SessionMaterialController::class, 'store'])->name('materials.store');
    Route::delete('/materials/{material}', [SessionMaterialController::class, 'destroy'])->name('materials.destroy');
    Route::post('/group-sessions/{groupSession}/join', [GroupSessionController::class, 'join'])->name('group-sessions.join');
    Route::delete('/group-sessions/{groupSession}/leave', [GroupSessionController::class, 'leave'])->name('group-sessions.leave');
    Route::patch('/group-sessions/{groupSession}/complete', [GroupSessionController::class, 'complete'])->name('group-sessions.complete');
    Route::patch('/group-sessions/{groupSession}/cancel', [GroupSessionController::class, 'cancel'])->name('group-sessions.cancel');
    Route::get('/group-sessions/{groupSession}/rate', [GroupSessionController::class, 'rateForm'])->name('group-sessions.rate');

    // Reports about a session or a student (reviewed by an admin).
    Route::get('/reports/new', [ReportController::class, 'create'])->name('reports.create');
    Route::post('/reports', [ReportController::class, 'store'])->name('reports.store');

    // Mentor credentials (proof of skill, reviewed by an admin).
    Route::get('/credentials', [CredentialController::class, 'index'])->name('credentials.index');
    Route::post('/credentials', [CredentialController::class, 'store'])->name('credentials.store');
    Route::delete('/credentials/{credential}', [CredentialController::class, 'destroy'])->name('credentials.destroy');
    Route::post('/group-sessions/{groupSession}/rate', [GroupSessionController::class, 'rate'])->name('group-sessions.rate.store');
});

// ADMIN features only.
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/students', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('/students/{user}', [AdminUserController::class, 'show'])->name('users.show');
    Route::delete('/students/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

    Route::get('/skills', [AdminSkillController::class, 'index'])->name('skills.index');
    Route::post('/categories', [AdminSkillController::class, 'storeCategory'])->name('categories.store');
    Route::delete('/categories/{category}', [AdminSkillController::class, 'destroyCategory'])->name('categories.destroy');
    Route::post('/skills', [AdminSkillController::class, 'storeSkill'])->name('skills.store');
    Route::delete('/skills/{skill}', [AdminSkillController::class, 'destroySkill'])->name('skills.destroy');

    Route::get('/group-sessions', [AdminGroupSessionController::class, 'index'])->name('group-sessions.index');
    Route::patch('/group-sessions/{groupSession}/cancel', [AdminGroupSessionController::class, 'cancel'])->name('group-sessions.cancel');

    Route::get('/credentials', [AdminCredentialController::class, 'index'])->name('credentials.index');
    Route::patch('/credentials/{credential}', [AdminCredentialController::class, 'review'])->name('credentials.review');

    Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
    Route::patch('/reports/{report}', [AdminReportController::class, 'handle'])->name('reports.handle');

    Route::get('/ratings', [AdminRatingController::class, 'index'])->name('ratings.index');
    Route::patch('/ratings/{rating}/remove-comment', [AdminRatingController::class, 'removeComment'])->name('ratings.remove-comment');
    Route::delete('/ratings/{rating}', [AdminRatingController::class, 'destroy'])->name('ratings.destroy');
});

require __DIR__.'/auth.php';
