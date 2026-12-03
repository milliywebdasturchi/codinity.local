<?php

use App\Http\Controllers\AcademyController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\ChallengeController;
use App\Http\Controllers\ChallengeManagementController;
use App\Http\Controllers\ContentManagementController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\InterviewQuestionController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectApplicationController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\SubmissionReviewController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::view('/', 'home')->name('home');

Route::post('/locale/{locale}', [LocaleController::class, 'update'])
    ->whereIn('locale', ['uz', 'ru'])
    ->name('locale.update');

Route::get('/developers/{username}', [ProfileController::class, 'show'])->name('profiles.show');
Route::get('/challenges', [ChallengeController::class, 'index'])->name('challenges.index');
Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
Route::get('/academy', [AcademyController::class, 'index'])->name('academy.index');
Route::get('/academy/{material}', [AcademyController::class, 'show'])->name('academy.show');
Route::get('/interview', [InterviewQuestionController::class, 'index'])->name('interview.index');
Route::get('/interview/{question}', [InterviewQuestionController::class, 'show'])->name('interview.show');
Route::get('/challenges/{challenge}', [ChallengeController::class, 'show'])->name('challenges.show');

Route::middleware('auth')->group(function () {
    Route::get('/bookmarks', [BookmarkController::class, 'index'])->name('bookmarks.index');
    Route::post('/academy/{material}/bookmark', [BookmarkController::class, 'storeMaterial'])->name('academy.bookmark');
    Route::delete('/academy/{material}/bookmark', [BookmarkController::class, 'destroyMaterial'])->name('academy.unbookmark');
    Route::post('/interview/{question}/bookmark', [BookmarkController::class, 'storeQuestion'])->name('interview.bookmark');
    Route::delete('/interview/{question}/bookmark', [BookmarkController::class, 'destroyQuestion'])->name('interview.unbookmark');
});

Route::middleware(['auth', 'verified'])
    ->prefix('manage/academy')
    ->name('academy-management.')
    ->group(function () {
        Route::get('/', [ContentManagementController::class, 'academyIndex'])->name('index');
        Route::get('/create', [ContentManagementController::class, 'academyCreate'])->name('create');
        Route::post('/', [ContentManagementController::class, 'academyStore'])->name('store');
        Route::get('/{material}/edit', [ContentManagementController::class, 'academyEdit'])->name('edit');
        Route::put('/{material}', [ContentManagementController::class, 'academyUpdate'])->name('update');
        Route::post('/{material}/archive', [ContentManagementController::class, 'academyArchive'])->name('archive');
    });

Route::middleware(['auth', 'verified'])
    ->prefix('manage/interview')
    ->name('interview-management.')
    ->group(function () {
        Route::get('/', [ContentManagementController::class, 'interviewIndex'])->name('index');
        Route::get('/create', [ContentManagementController::class, 'interviewCreate'])->name('create');
        Route::post('/', [ContentManagementController::class, 'interviewStore'])->name('store');
        Route::get('/{question}/edit', [ContentManagementController::class, 'interviewEdit'])->name('edit');
        Route::put('/{question}', [ContentManagementController::class, 'interviewUpdate'])->name('update');
        Route::post('/{question}/archive', [ContentManagementController::class, 'interviewArchive'])->name('archive');
    });

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
    Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::post('/projects/{project}/applications', [ProjectApplicationController::class, 'store'])->name('projects.applications.store');
    Route::post('/projects/{project}/applications/{application}/accept', [ProjectApplicationController::class, 'accept'])->name('projects.applications.accept');
    Route::post('/projects/{project}/applications/{application}/reject', [ProjectApplicationController::class, 'reject'])->name('projects.applications.reject');
    Route::post('/projects/{project}/complete', [ProjectController::class, 'finish'])->name('projects.complete');
    Route::post('/projects/{project}/archive', [ProjectController::class, 'archive'])->name('projects.archive');
});

Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware('signed')
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('/dashboard', fn () => view('dashboard'))
        ->middleware('verified')
        ->name('dashboard');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/challenges/{challenge}/join', [ChallengeController::class, 'join'])
        ->name('challenges.join');
    Route::post('/challenges/{challenge}/submissions', [SubmissionController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('challenges.submissions.store');
});

Route::middleware(['auth', 'verified'])
    ->prefix('manage/challenges')
    ->name('challenge-management.')
    ->group(function () {
        Route::get('/', [ChallengeManagementController::class, 'index'])->name('index');
        Route::get('/create', [ChallengeManagementController::class, 'create'])->name('create');
        Route::post('/', [ChallengeManagementController::class, 'store'])->name('store');
        Route::get('/{challenge}', [ChallengeManagementController::class, 'show'])->name('show');
        Route::get('/{challenge}/edit', [ChallengeManagementController::class, 'edit'])->name('edit');
        Route::put('/{challenge}', [ChallengeManagementController::class, 'update'])->name('update');
        Route::post('/{challenge}/submit-review', [ChallengeManagementController::class, 'submitForReview'])->name('submit-review');
        Route::get('/{challenge}/review', [ChallengeManagementController::class, 'review'])->name('review');
        Route::post('/{challenge}/publish', [ChallengeManagementController::class, 'publish'])->name('publish');
        Route::post('/{challenge}/request-changes', [ChallengeManagementController::class, 'requestChanges'])->name('request-changes');
        Route::post('/{challenge}/archive', [ChallengeManagementController::class, 'archive'])->name('archive');
    });

Route::middleware(['auth', 'verified'])
    ->prefix('review/submissions')
    ->name('submission-reviews.')
    ->group(function () {
        Route::get('/', [SubmissionReviewController::class, 'index'])->name('index');
        Route::get('/{submission}', [SubmissionReviewController::class, 'show'])->name('show');
        Route::post('/{submission}', [SubmissionReviewController::class, 'store'])->name('store');
    });
