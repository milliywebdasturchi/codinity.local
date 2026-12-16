<?php

use App\Http\Controllers\AcademyController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\ChallengeCodeController;
use App\Http\Controllers\ChallengeController;
use App\Http\Controllers\ChallengeManagementController;
use App\Http\Controllers\ContentManagementController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\ForumModerationController;
use App\Http\Controllers\InterviewQuestionController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OAuthController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectApplicationController;
use App\Http\Controllers\ProjectController;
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

// The landing page is for guests; signed-in users go straight to the challenges.
Route::get('/', fn () => auth()->check() ? redirect(auth()->user()->homeRoute()) : view('home'))->name('home');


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
Route::get('/challenges/random', [ChallengeController::class, 'random'])->name('challenges.random');
Route::get('/challenges/{challenge}', [ChallengeController::class, 'show'])->name('challenges.show');
Route::get('/challenges/{challenge}/sign-in', [ChallengeController::class, 'signIn'])->name('challenges.sign-in');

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
    Route::post('/projects/{project}/members/{user}/recognize', [\App\Http\Controllers\ProjectRecognitionController::class, 'toggle'])->name('projects.members.recognize');
    Route::post('/projects/{project}/archive', [ProjectController::class, 'archive'])->name('projects.archive');
});

Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');

Route::middleware('guest')->group(function () {
    Route::get('/auth/{provider}/redirect', [OAuthController::class, 'redirect'])->whereIn('provider', ['google', 'github', 'apple'])->middleware('throttle:20,1')->name('oauth.redirect');
    Route::match(['get', 'post'], '/auth/{provider}/callback', [OAuthController::class, 'callback'])->whereIn('provider', ['google', 'github', 'apple'])->middleware('throttle:20,1')->name('oauth.callback');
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

    Route::get('/dashboard', \App\Http\Controllers\DashboardController::class)
        ->middleware('verified')
        ->name('dashboard');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/challenges/{challenge}/join', [ChallengeController::class, 'join'])
        ->name('challenges.join');
    Route::post('/challenges/{challenge}/run', [ChallengeCodeController::class, 'run'])
        ->middleware('throttle:20,1,challenge-run')
        ->name('challenges.run');
    Route::post('/challenges/{challenge}/submit', [ChallengeCodeController::class, 'submit'])
        ->middleware('throttle:10,1,challenge-submit')
        ->name('challenges.submit');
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

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/community/create', [ForumController::class, 'create'])->name('forum.create');
    Route::post('/community', [ForumController::class, 'store'])->middleware('throttle:5,1,forum-topic')->name('forum.store');
    Route::get('/community/{topic}/edit', [ForumController::class, 'edit'])->name('forum.edit');
    Route::put('/community/{topic}', [ForumController::class, 'update'])->name('forum.update');
    Route::post('/community/{topic}/follow', [ForumController::class, 'follow'])->name('forum.follow');
    Route::post('/community/replies/{reply}/helpful', [ForumController::class, 'helpful'])->name('forum.replies.helpful');

    Route::middleware('throttle:20,1,forum-post')->group(function () {
        Route::post('/community/{topic}/replies', [ForumController::class, 'reply'])->name('forum.reply');
        Route::post('/community/replies/{reply}/comments', [ForumController::class, 'comment'])->name('forum.replies.comment');
        Route::post('/community/{topic}/report', [ForumModerationController::class, 'reportTopic'])->name('forum.report');
        Route::post('/community/replies/{reply}/report', [ForumModerationController::class, 'reportReply'])->name('forum.replies.report');
    });

    Route::get('/moderation/reports', [ForumModerationController::class, 'reports'])->name('forum.reports');
    Route::post('/moderation/reports/{report}', [ForumModerationController::class, 'closeReport'])->name('forum.reports.close');
    Route::post('/community/{topic}/toggle-hidden', [ForumModerationController::class, 'toggleHidden'])->name('forum.toggle-hidden');
    Route::post('/community/{topic}/toggle-closed', [ForumModerationController::class, 'toggleClosed'])->name('forum.toggle-closed');
    Route::delete('/community/{topic}', [ForumModerationController::class, 'destroyTopic'])->name('forum.destroy');
    Route::delete('/community/replies/{reply}', [ForumModerationController::class, 'destroyReply'])->name('forum.replies.destroy');
});

Route::get('/community', [ForumController::class, 'index'])->name('forum.index');
Route::get('/community/{topic}', [ForumController::class, 'show'])->name('forum.show');

Route::get('/moderation', \App\Http\Controllers\ModerationDashboardController::class)
    ->middleware(['auth', 'verified', 'can:moderate-desk'])
    ->name('moderation.dashboard');

Route::middleware(['auth', 'verified', 'can:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/plans', [\App\Http\Controllers\Admin\PlanController::class, 'index'])->name('plans.index');
        Route::post('/plans', [\App\Http\Controllers\Admin\PlanController::class, 'store'])->name('plans.store');
        Route::put('/plans/{plan}', [\App\Http\Controllers\Admin\PlanController::class, 'update'])->name('plans.update');
        Route::post('/users/{user}/subscription', [\App\Http\Controllers\Admin\PlanController::class, 'grant'])->name('subscriptions.grant');
        Route::delete('/users/{user}/subscription', [\App\Http\Controllers\Admin\PlanController::class, 'cancel'])->name('subscriptions.cancel');
        Route::post('/users/{user}/certificates', [\App\Http\Controllers\Admin\CertificateController::class, 'store'])->name('certificates.store');
        Route::delete('/certificates/{certificate}', [\App\Http\Controllers\Admin\CertificateController::class, 'destroy'])->name('certificates.destroy');
        Route::get('/projects', [\App\Http\Controllers\Admin\ProjectController::class, 'index'])->name('projects.index');
        Route::get('/reports', \App\Http\Controllers\Admin\ReportController::class)->name('reports');
        Route::get('/roles', [\App\Http\Controllers\Admin\SystemController::class, 'roles'])->name('roles.index');
        Route::put('/roles/{role}', [\App\Http\Controllers\Admin\SystemController::class, 'updateRole'])->name('roles.update');
        Route::get('/settings', [\App\Http\Controllers\Admin\SystemController::class, 'settings'])->name('settings.edit');
        Route::put('/settings', [\App\Http\Controllers\Admin\SystemController::class, 'updateSettings'])->name('settings.update');
        Route::get('/oauth', [\App\Http\Controllers\Admin\SystemController::class, 'oauth'])->name('oauth.edit');
        Route::put('/oauth', [\App\Http\Controllers\Admin\SystemController::class, 'updateOauth'])->name('oauth.update');
        Route::get('/judge', [\App\Http\Controllers\Admin\SystemController::class, 'judge'])->name('judge.edit');
        Route::put('/judge', [\App\Http\Controllers\Admin\SystemController::class, 'updateJudge'])->name('judge.update');
        Route::post('/judge/test', [\App\Http\Controllers\Admin\SystemController::class, 'testJudge'])->middleware('throttle:10,1,judge-test')->name('judge.test');
        Route::get('/translations', [\App\Http\Controllers\Admin\SystemController::class, 'translations'])->name('translations.index');
        Route::put('/translations', [\App\Http\Controllers\Admin\SystemController::class, 'updateTranslation'])->name('translations.update');
        Route::get('/audit', [\App\Http\Controllers\Admin\DashboardController::class, 'audit'])->name('audit');
        Route::get('/users', [\App\Http\Controllers\Admin\UserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [\App\Http\Controllers\Admin\UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [\App\Http\Controllers\Admin\UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/toggle-block', [\App\Http\Controllers\Admin\UserController::class, 'toggleBlock'])->name('users.toggle-block');
        Route::get('/technologies', [\App\Http\Controllers\Admin\TechnologyController::class, 'index'])->name('technologies.index');
        Route::post('/technologies', [\App\Http\Controllers\Admin\TechnologyController::class, 'store'])->name('technologies.store');
        Route::put('/technologies/{technology}', [\App\Http\Controllers\Admin\TechnologyController::class, 'update'])->whereNumber('technology')->name('technologies.update');
        Route::delete('/technologies/{technology}', [\App\Http\Controllers\Admin\TechnologyController::class, 'destroy'])->whereNumber('technology')->name('technologies.destroy');
        Route::get('/categories/{type}', [\App\Http\Controllers\Admin\CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories/{type}', [\App\Http\Controllers\Admin\CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{type}/{category}', [\App\Http\Controllers\Admin\CategoryController::class, 'update'])->whereNumber('category')->name('categories.update');
    });

Route::get('/pricing', function () {
    $user = auth()->user();

    return view('plans.index', [
        'plans' => \App\Models\Plan::where('is_active', true)->orderBy('price')->orderBy('id')->get(),
        'subscription' => $user?->activeSubscription(),
        'currentPlan' => $user?->currentPlan(),
    ]);
})->name('plans.index');

Route::get('/search/suggest', \App\Http\Controllers\SearchController::class)->middleware('throttle:60,1,search')->name('search.suggest');
// The old search page is gone (search lives in a modal); keep old links alive.
Route::redirect('/search', '/', 301);

foreach (['about', 'faq', 'contact', 'terms', 'privacy'] as $page) {
    Route::view('/'.$page, 'page', ['page' => $page])->name('pages.'.$page);
}

Route::get('/developers/{username}/avatar', [\App\Http\Controllers\AccountController::class, 'showAvatar'])->name('profiles.avatar');

Route::middleware(['auth', 'throttle:10,1,account'])->group(function () {
    Route::put('/profile/email-preferences', [\App\Http\Controllers\AccountController::class, 'updateEmailPreferences'])->name('profile.email-preferences.update');
    Route::put('/profile/password', [\App\Http\Controllers\AccountController::class, 'updatePassword'])->name('profile.password.update');
    Route::post('/profile/avatar', [\App\Http\Controllers\AccountController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/profile/avatar', [\App\Http\Controllers\AccountController::class, 'destroyAvatar'])->name('profile.avatar.destroy');
});