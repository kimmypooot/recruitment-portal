<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackgroundInvestigationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImisSsoLogoutController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SeoController;
use App\Models\EoptResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/robots.txt', [SeoController::class, 'robots']);
Route::get('/sitemap.xml', [SeoController::class, 'sitemap']);

Route::get('/', [HomeController::class, 'index']);
Route::get('/how-to-apply', fn () => Inertia::render('HowToApply'));
Route::get('/help', fn () => Inertia::render('Help'));
Route::get('/about', fn () => Inertia::render('About'));
Route::get('/privacy-policy', fn () => Inertia::render('PrivacyPolicy'));
Route::get('/terms-of-service', fn () => Inertia::render('TermsOfService'));
Route::get('/login', fn () => Inertia::render('Auth/Login'))->name('login');
// Where the IMIS portal sends HR staff and board members (see ImisSsoController)
Route::get('/sso', fn () => Inertia::render('Auth/ImisSso'));
// IMIS signs the person out of the portal when they sign out of IMIS.
Route::middleware('throttle:60,1')->post('/sso/logout', ImisSsoLogoutController::class);
Route::get('/register', fn () => Inertia::render('Auth/Register'));

// Password reset
Route::get('/forgot-password', [PasswordResetController::class, 'forgotPassword'])
    ->middleware('guest')->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
    ->middleware(['guest', 'throttle:3,1'])->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])
    ->middleware('guest')->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])
    ->middleware(['guest', 'throttle:5,1'])->name('password.update');

// Email verification
Route::get('/email/verify', fn () => Inertia::render('Auth/VerifyEmail'))
    ->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
    ->middleware('signed')->name('verification.verify');
Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])
    ->middleware('throttle:6,1')->name('verification.send');

Route::get('/vacancies/{id}/apply', fn ($id) => Inertia::render('Vacancies/Apply', ['vacancyId' => (int) $id]));

Route::get('/track-application', fn () => Inertia::render('Public/TrackApplication'));

Route::get('/background-investigation/upload/{token}', [BackgroundInvestigationController::class, 'showUploadForm']);
Route::post('/background-investigation/upload/{token}', [BackgroundInvestigationController::class, 'upload']);
Route::get('/background-investigation/pdf/{report}', [BackgroundInvestigationController::class, 'viewPdf']);

Route::get('/profile/documents/{path}', [ProfileController::class, 'serveDocument'])
    ->where('path', '.*');
Route::get('/profile/photo', [ProfileController::class, 'servePhoto']);

Route::get('/auth/google', [AuthController::class, 'googleRedirect']);
Route::get('/auth/google/callback', [AuthController::class, 'googleCallback'])
    ->middleware('throttle:5,1');
Route::get('/auth/google/callback-handler', fn () => Inertia::render('Auth/GoogleCallback'))
    ->name('auth.google.callback-handler');

// Applicant pages — auth enforced by API routes and client-side guards
Route::prefix('applicant')->group(function () {
    Route::get('/dashboard', fn () => Inertia::render('Applicant/Dashboard'));
    Route::get('/applications', fn () => Inertia::render('Applicant/Applications'));
    Route::get('/notifications', fn () => Inertia::render('Applicant/Notifications'));
    Route::get('/complete-profile', fn () => Inertia::render('Applicant/CompleteProfile'));
    Route::get('/help', fn () => Inertia::render('Applicant/Help'));
});

// Admin pages — auth enforced by API routes and client-side guards
Route::prefix('admin')->group(function () {
    Route::get('/dashboard', fn () => Inertia::render('Admin/Dashboard'));
    Route::get('/vacancies', fn () => Inertia::render('Admin/Vacancies'));
    Route::get('/applications', fn () => Inertia::render('Admin/Applications'));
    Route::get('/users', fn () => Inertia::render('Admin/Users'));
    Route::get('/audit-logs', fn () => Inertia::render('Admin/AuditLogs'));
    Route::get('/hrmpsb', fn () => Inertia::render('Admin/Hrmpsb'));
    Route::get('/reports', fn () => Inertia::render('Admin/Reports'));
    Route::get('/competencies', fn () => Inertia::render('Admin/Competencies'));
    Route::get('/feedbacks', fn () => Inertia::render('Admin/Feedbacks'));
    Route::get('/email-templates', fn () => Inertia::render('Admin/EmailTemplates'));
    Route::get('/help', fn () => Inertia::render('Admin/Help'));
});

// HRMPSB evaluation pages — auth enforced by API routes and client-side guards
// Backend stage-gating via pipeline-stage middleware prevents direct URL access to locked stages
Route::prefix('hrmpsb')->group(function () {
    Route::get('/dashboard', fn () => Inertia::render('Hrmpsb/Dashboard'));
    Route::get('/pipeline/{vacancy}', fn ($vacancy) => Inertia::render('Hrmpsb/PipelineBoard', ['vacancyId' => (int) $vacancy]))
        ->middleware('pipeline-stage:pre-assessment');
    Route::get('/pre-assessment/{vacancy}', fn ($vacancy) => Inertia::render('Hrmpsb/PreAssessment', ['vacancyId' => (int) $vacancy]))
        ->middleware('pipeline-stage:pre-assessment');
    Route::get('/qs-evaluation/{vacancy}', fn ($vacancy) => Inertia::render('Hrmpsb/QsEvaluation', ['vacancyId' => (int) $vacancy]))
        ->middleware('pipeline-stage:qs');
    Route::get('/qs-results/{vacancy}', fn ($vacancy) => Inertia::render('Hrmpsb/QsResults', ['vacancyId' => (int) $vacancy]))
        ->middleware('pipeline-stage:qs');
    Route::get('/exam-schedule/{vacancy}', fn ($vacancy, Request $r) => Inertia::render('Hrmpsb/ExamScheduler', ['vacancyId' => (int) $vacancy, 'exam_type' => $r->query('exam_type', 'TWE')]))
        ->middleware('pipeline-stage:twe');
    Route::get('/exam-results/{vacancy}', fn ($vacancy, Request $r) => Inertia::render('Hrmpsb/ExamResults', ['vacancyId' => (int) $vacancy, 'exam_type' => $r->query('exam_type', 'TWE')]))
        ->middleware('pipeline-stage:twe');
    Route::get('/cbwe-rating/{vacancy}', fn ($vacancy) => Inertia::render('Hrmpsb/CbweRating', ['vacancyId' => (int) $vacancy]))
        ->middleware('pipeline-stage:cbwe');
    Route::get('/bei-schedule/{vacancy}', fn ($vacancy) => Inertia::render('Hrmpsb/BeiScheduler', ['vacancyId' => (int) $vacancy]))
        ->middleware('pipeline-stage:bei');
    Route::get('/bei-rating/{vacancy}', fn ($vacancy) => Inertia::render('Hrmpsb/BeiRating', ['vacancyId' => (int) $vacancy]))
        ->middleware('pipeline-stage:bei');
    Route::get('/eopt/{vacancy}', fn ($vacancy) => Inertia::render('Hrmpsb/Eopt', ['vacancyId' => (int) $vacancy]))
        ->middleware('pipeline-stage:eopt');
    Route::get('/background-check/{vacancy}', fn ($vacancy) => Inertia::render('Hrmpsb/BackgroundCheck', ['vacancyId' => (int) $vacancy]))
        ->middleware('pipeline-stage:background');
    Route::get('/deliberation/{vacancy}', fn ($vacancy) => Inertia::render('Hrmpsb/Deliberation', ['vacancyId' => (int) $vacancy]))
        ->middleware('pipeline-stage:deliberation');
    Route::get('/applicants/{vacancy}', fn ($vacancy) => Inertia::render('Hrmpsb/Applicants', ['vacancyId' => (int) $vacancy]));
    Route::get('/aa-decisions', fn () => Inertia::render('Hrmpsb/AaDecisions'));
    Route::get('/help', fn () => Inertia::render('Hrmpsb/Help'));
});

// Appointing Authority pages (separate from HRMPSB — AA is the final decision maker)
Route::prefix('appointing-authority')->group(function () {
    Route::get('/dashboard', fn () => Inertia::render('AppointingAuthority/Dashboard'));
    Route::get('/{vacancy}', fn ($vacancy) => Inertia::render('Hrmpsb/AppointingAuthority', [
        'vacancyId' => (int) $vacancy,
        'eoptDefinitions' => EoptResult::getAllDefinitions(),
    ]));
});

// Dev error preview — only registered in local environment
if (app()->environment('local')) {
    Route::get('/_error/{code}', function ($code) {
        $status = (int) match ($code) {
            '400', '401', '403', '404', '419', '429', '500', '503' => $code,
            default => 404,
        };

        return Inertia::render('Error', ['status' => $status])
            ->toResponse(request())
            ->setStatusCode($status);
    });
}
