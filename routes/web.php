<?php

use App\Http\Controllers\AdminSecuritySettingsController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\FirstAdminController;
use App\Http\Controllers\LcpController;
use App\Http\Controllers\LocationLookupController;
use App\Http\Controllers\ModemController;
use App\Http\Controllers\NapController;
use App\Http\Controllers\NetworkCsvTemplateController;
use App\Http\Controllers\OltController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PasswordRotationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\SubscriberApplicationController;
use App\Http\Controllers\SubscriberApplicationDocumentController;
use App\Http\Controllers\SubscriberController;
use App\Http\Controllers\SubscriberPackageChangeRequestController;
use App\Http\Controllers\SubscriberPortalController;
use App\Http\Controllers\SubscriberSupportController;
use App\Http\Controllers\TwoFactorAuthenticationController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\UserProfileController;
use App\Http\Middleware\EnsureAdministrator;
use App\Http\Middleware\EnsureRolePermission;
use App\Http\Middleware\EnsureStaff;
use App\Http\Middleware\EnsureSubscriber;
use Illuminate\Support\Facades\Route;

Route::get('/password/forgot', [PasswordResetController::class, 'request'])->name('password.request');
Route::post('/password/forgot', [PasswordResetController::class, 'email'])->middleware('throttle:3,1')->name('password.email');
Route::get('/password/reset/pin', [PasswordResetController::class, 'pin'])->name('password.pin');
Route::post('/password/reset/pin/verify', [PasswordResetController::class, 'verifyPin'])->middleware('throttle:5,1')->name('password.pin.verify');
Route::get('/password/reset/new', [PasswordResetController::class, 'newPassword'])->name('password.new');
Route::post('/password/reset/new', [PasswordResetController::class, 'updateWithPin'])->middleware('throttle:5,1')->name('password.new.update');
Route::get('/password/reset/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
Route::post('/password/reset', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');

Route::get('/admin-login', fn () => redirect()->route('filament.admin.auth.login'))->name('portal.admin.login');
Route::get('/staff-login', fn () => redirect()->route('filament.staff.auth.login'))->name('portal.staff.login');
Route::get('/subscriber-login', fn () => redirect()->route('subscriber.login'))->name('portal.subscriber.login');
Route::get('/subscriber/apply', [SubscriberPortalController::class, 'startApplication'])->name('subscriber.apply.start');
Route::get('/subscriber/login', [SubscriberPortalController::class, 'login'])->name('subscriber.login');
Route::post('/subscriber/login', [SubscriberPortalController::class, 'authenticate'])->name('subscriber.login.store');

Route::middleware('guest')->group(function (): void {
    Route::get('/subscriber/register', [SubscriberPortalController::class, 'register'])->name('subscriber.register');
    Route::post('/subscriber/register', [SubscriberPortalController::class, 'store'])->middleware('throttle:3,1')->name('subscriber.register.store');
    Route::get('/login', fn () => redirect()->route('landing'))->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/setup', [FirstAdminController::class, 'create'])->name('setup');
    Route::post('/setup', [FirstAdminController::class, 'store'])->middleware('throttle:3,1')->name('setup.store');
});

Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');
Route::redirect('/landing', '/')->name('landing');
Route::view('/privacy-policy', 'legal.document', ['document' => 'privacy'])->name('legal.privacy');
Route::view('/eula', 'legal.document', ['document' => 'eula'])->name('legal.eula');
Route::view('/terms-of-service', 'legal.document', ['document' => 'terms'])->name('legal.terms');
Route::get('/two-factor-challenge', [TwoFactorAuthenticationController::class, 'challenge'])->name('two-factor.challenge');
Route::post('/two-factor-challenge', [TwoFactorAuthenticationController::class, 'verifyChallenge'])->middleware('throttle:3,1')->name('two-factor.challenge.verify');
Route::get('/session/expired', [SessionController::class, 'expired'])->middleware('throttle:30,1')->name('session.expired');
Route::post('/subscriber/contact-support', [SubscriberSupportController::class, 'store'])->middleware('throttle:3,1')->name('subscriber.support.store');

Route::middleware('auth')->group(function (): void {
    Route::get('/password/rotation', [PasswordRotationController::class, 'show'])->name('password.rotation.show');
    Route::post('/password/rotation/send-code', [PasswordRotationController::class, 'sendCode'])->middleware('throttle:3,1')->name('password.rotation.send-code');
    Route::get('/password/rotation/verify', [PasswordRotationController::class, 'verify'])->name('password.rotation.verify');
    Route::post('/password/rotation/verify', [PasswordRotationController::class, 'verifyCode'])->middleware('throttle:5,1')->name('password.rotation.verify-code');
    Route::get('/password/rotation/set', [PasswordRotationController::class, 'setPassword'])->name('password.rotation.set');
    Route::put('/password/rotation', [PasswordRotationController::class, 'update'])->middleware('throttle:5,1')->name('password.rotation.update');
    Route::post('/subscriber-package-requests/{subscriberPackageChangeRequest}/approve', [SubscriberPackageChangeRequestController::class, 'approve'])
        ->middleware(EnsureRolePermission::class.':subscribers:edit')
        ->name('subscriber-package-requests.approve');
    Route::post('/subscriber-package-requests/{subscriberPackageChangeRequest}/reject', [SubscriberPackageChangeRequestController::class, 'reject'])
        ->middleware(EnsureRolePermission::class.':subscribers:edit')
        ->name('subscriber-package-requests.reject');
    Route::get('/subscriber-package-requests/{subscriberPackageChangeRequest}/documents/{document}', [SubscriberPackageChangeRequestController::class, 'downloadDocument'])
        ->middleware(EnsureRolePermission::class.':subscribers:view')
        ->name('subscriber-package-requests.documents.download');
    Route::get('/subscriber-package-requests/{subscriberPackageChangeRequest}/documents/{document}/preview', [SubscriberPackageChangeRequestController::class, 'previewDocument'])
        ->middleware(EnsureRolePermission::class.':subscribers:view')
        ->name('subscriber-package-requests.documents.preview');
    Route::get('/subscriber-applications/count', [SubscriberApplicationController::class, 'count'])
        ->middleware(EnsureRolePermission::class.':subscribers:view')
        ->name('subscriber-applications.count');
    Route::post('/session/activity', [SessionController::class, 'activity'])->name('session.activity');
    Route::get('/two-factor', [TwoFactorAuthenticationController::class, 'show'])->name('two-factor.show');
    Route::post('/two-factor/setup', [TwoFactorAuthenticationController::class, 'startSetup'])->middleware('throttle:3,1')->name('two-factor.setup');
    Route::post('/two-factor/cancel-setup', [TwoFactorAuthenticationController::class, 'cancelSetup'])->name('two-factor.cancel-setup');
    Route::post('/two-factor/confirm', [TwoFactorAuthenticationController::class, 'confirmSetup'])->middleware('throttle:3,1')->name('two-factor.confirm');
    Route::delete('/two-factor', [TwoFactorAuthenticationController::class, 'disable'])->middleware('throttle:3,1')->name('two-factor.disable');
    Route::get('/staff/dashboard', fn () => redirect()->route('filament.staff.pages.dashboard'))
        ->middleware(EnsureStaff::class)
        ->name('staff.dashboard');

    $staffPanelResourceRoute = static fn (): string => auth()->user()?->role === 'ADMIN' ? 'admin' : 'staff';

    Route::middleware(EnsureRolePermission::class.':olts:view|lcps:view|naps:view|subscribers:view')->prefix('location-lookup')->name('location-lookup.')->group(function (): void {
        Route::get('/search', [LocationLookupController::class, 'search'])->name('search');
        Route::get('/reverse', [LocationLookupController::class, 'reverse'])->name('reverse');
    });

    Route::get('/profile', [UserProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [UserProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [UserProfileController::class, 'updatePassword'])->middleware('throttle:5,1')->name('profile.password.update');
    Route::get('/archive', [ArchiveController::class, 'index'])->name('archive.index');
    Route::post('/archive/{type}/{record}/restore', [ArchiveController::class, 'restore'])->name('archive.restore');

    Route::prefix('subscriber')->name('subscriber.')->middleware(EnsureSubscriber::class)->group(function (): void {
        Route::get('/password/change', [SubscriberPortalController::class, 'showPasswordChange'])->name('password.change');
        Route::post('/password/change/send-code', [SubscriberPortalController::class, 'sendTemporaryPasswordPin'])
            ->middleware('throttle:3,1')
            ->name('password.change.send-code');
        Route::get('/password/change/verify', [SubscriberPortalController::class, 'showTemporaryPasswordPin'])->name('password.change.verify');
        Route::post('/password/change/verify', [SubscriberPortalController::class, 'verifyTemporaryPasswordPin'])
            ->middleware('throttle:5,1')
            ->name('password.change.verify.submit');
        Route::get('/password/change/set', [SubscriberPortalController::class, 'showTemporaryPasswordForm'])->name('password.change.set');
        Route::put('/password/change', [SubscriberPortalController::class, 'changeTemporaryPassword'])
            ->middleware('throttle:5,1')
            ->name('password.change.update');
        Route::get('/security', [SubscriberPortalController::class, 'security'])->middleware(EnsureRolePermission::class.':subscriber_profile:view')->name('security');
        Route::post('/security/deactivation-request', [SubscriberPortalController::class, 'requestDeactivation'])->middleware(['throttle:3,1', EnsureRolePermission::class.':subscriber_profile:create'])->name('security.deactivation-request');
        Route::get('/help-support', [SubscriberPortalController::class, 'helpSupport'])->name('help-support');
        Route::get('/application-ticket', [SubscriberPortalController::class, 'issueApplicationTicket'])->middleware(['throttle:5,1', EnsureRolePermission::class.':subscriber_dashboard:view'])->name('application-ticket');
        Route::get('/dashboard', [SubscriberPortalController::class, 'dashboard'])->middleware(EnsureRolePermission::class.':subscriber_dashboard:view')->name('dashboard');
        Route::get('/billing', [SubscriberPortalController::class, 'billing'])->middleware(EnsureRolePermission::class.':subscriber_dashboard:view')->name('billing');
        Route::post('/billing/{invoice}/payment', [SubscriberPortalController::class, 'reportPayment'])->middleware([EnsureRolePermission::class.':subscriber_dashboard:create', 'throttle:10,1'])->name('billing.payment.report');
        Route::get('/packages', [SubscriberPortalController::class, 'packages'])->middleware(EnsureRolePermission::class.':subscriber_packages:view')->name('packages');
        Route::get('/requirements/{field}', [SubscriberPortalController::class, 'previewSavedRequirement'])->middleware(EnsureRolePermission::class.':subscriber_packages:view')->name('requirements.preview');
        Route::patch('/package', [SubscriberPortalController::class, 'updatePackage'])->middleware(EnsureRolePermission::class.':subscriber_packages:create')->name('package.update');
        Route::get('/profile', [SubscriberPortalController::class, 'profile'])->middleware(EnsureRolePermission::class.':subscriber_profile:view')->name('profile');
        Route::get('/settings', [SubscriberPortalController::class, 'settings'])->middleware(EnsureRolePermission::class.':subscriber_profile:view')->name('settings');
        Route::patch('/profile', [UserProfileController::class, 'update'])->middleware(EnsureRolePermission::class.':subscriber_profile:edit')->name('profile.update');
        Route::put('/profile/password', [UserProfileController::class, 'updatePassword'])->middleware([EnsureRolePermission::class.':subscriber_profile:edit', 'throttle:5,1'])->name('profile.password.update');
    });

    Route::middleware(EnsureAdministrator::class)->group(function (): void {
        Route::put('/admin/security-settings', [AdminSecuritySettingsController::class, 'update'])->name('admin.security.update');
        Route::patch('/admin/security-settings/login-captcha', [AdminSecuritySettingsController::class, 'updateLoginCaptcha'])->name('admin.security.login-captcha.update');
        Route::patch('/admin/security-accounts/{user}', [AdminSecuritySettingsController::class, 'updateAccount'])->name('admin.security.accounts.update');
        Route::put('/admin/security-roles/{role}', [AdminSecuritySettingsController::class, 'updateRole'])->name('admin.security.roles.update');
        Route::get('/dashboard', fn () => redirect()->route('filament.admin.pages.dashboard'))->name('dashboard');
        Route::get('/network-map', fn () => redirect()->route('filament.admin.pages.network-map'))->name('network-map');
        Route::get('/reports/download', [ReportController::class, 'download'])->name('reports.download');
        Route::get('/reports', fn () => redirect()->route('filament.admin.pages.reports', request()->query()))->name('reports.index');
        Route::get('/packages', fn () => redirect()->route('filament.admin.resources.packages.index'))->name('packages.index');
        Route::resource('/packages', PackageController::class)->only(['store', 'update', 'destroy']);
        Route::post('/packages/bulk-status', [PackageController::class, 'bulkStatus'])->name('packages.bulk-status');
        Route::post('/packages/{package}/restore', [PackageController::class, 'restore'])->name('packages.restore');

        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/active', [UserManagementController::class, 'toggleActive'])->name('users.active');

        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
        Route::put('/roles/users/{user}', [RoleController::class, 'assign'])->name('roles.assign');
    });

    Route::get('/modems', fn () => redirect()->route('filament.'.$staffPanelResourceRoute().'.resources.modems.index'))->middleware(EnsureRolePermission::class.':modems:view')->name('modems.index');
    Route::get('/modems/create', fn () => redirect()->route('filament.'.$staffPanelResourceRoute().'.resources.modems.index', ['action' => 'create']))->middleware(EnsureRolePermission::class.':modems:create')->name('modems.create');
    Route::get('/modems/import-template', [NetworkCsvTemplateController::class, 'modems'])->middleware(EnsureRolePermission::class.':modems:create')->name('modems.import-template');
    Route::resource('/modems', ModemController::class)->only(['store', 'update', 'destroy'])
        ->middlewareFor('store', EnsureRolePermission::class.':modems:create')
        ->middlewareFor('update', EnsureRolePermission::class.':modems:edit')
        ->middlewareFor('destroy', EnsureRolePermission::class.':modems:archive');

    Route::get('/olts', fn () => redirect()->route('filament.'.$staffPanelResourceRoute().'.resources.olts.index'))->middleware(EnsureRolePermission::class.':olts:view')->name('olts.index');
    Route::patch('/olts/{olt}/status', [OltController::class, 'toggleStatus'])->middleware(EnsureRolePermission::class.':olts:edit')->name('olts.status');
    Route::resource('/olts', OltController::class)->only(['store', 'update', 'destroy'])
        ->middlewareFor('store', EnsureRolePermission::class.':olts:create')
        ->middlewareFor('update', EnsureRolePermission::class.':olts:edit')
        ->middlewareFor('destroy', EnsureRolePermission::class.':olts:archive');
    Route::get('/olts/{olt}/details', [OltController::class, 'details'])->middleware(EnsureRolePermission::class.':olts:view')->name('olts.details');
    Route::get('/lcps', fn () => redirect()->route('filament.'.$staffPanelResourceRoute().'.resources.lcps.index'))->middleware(EnsureRolePermission::class.':lcps:view')->name('lcps.index');
    Route::get('/lcps/import-template', [NetworkCsvTemplateController::class, 'lcps'])->middleware(EnsureRolePermission::class.':lcps:view')->name('lcps.import-template');
    Route::patch('/lcps/{lcp}/status', [LcpController::class, 'toggleStatus'])->middleware(EnsureRolePermission::class.':lcps:edit')->name('lcps.status');
    Route::resource('/lcps', LcpController::class)->only(['store', 'update', 'destroy'])
        ->middlewareFor('store', EnsureRolePermission::class.':lcps:create')
        ->middlewareFor('update', EnsureRolePermission::class.':lcps:edit')
        ->middlewareFor('destroy', EnsureRolePermission::class.':lcps:archive');
    Route::get('/lcps/{lcp}/details', [LcpController::class, 'details'])->middleware(EnsureRolePermission::class.':lcps:view')->name('lcps.details');
    Route::get('/naps', fn () => redirect()->route('filament.'.$staffPanelResourceRoute().'.resources.naps.index'))->middleware(EnsureRolePermission::class.':naps:view')->name('naps.index');
    Route::get('/naps/import-template', [NetworkCsvTemplateController::class, 'naps'])->middleware(EnsureRolePermission::class.':naps:view')->name('naps.import-template');
    Route::resource('/naps', NapController::class)->only(['store', 'update', 'destroy'])
        ->middlewareFor('store', EnsureRolePermission::class.':naps:create')
        ->middlewareFor('update', EnsureRolePermission::class.':naps:edit')
        ->middlewareFor('destroy', EnsureRolePermission::class.':naps:archive');
    Route::get('/naps/{nap}/details', [NapController::class, 'details'])->middleware(EnsureRolePermission::class.':naps:view')->name('naps.details');
    Route::get('/subscribers/{subscriber}/details', [SubscriberController::class, 'details'])->middleware(EnsureRolePermission::class.':subscribers:view')->name('subscribers.details');
    Route::post('/subscribers/{subscriber}/restore', [SubscriberController::class, 'restore'])->middleware(EnsureRolePermission::class.':subscribers:archive')->name('subscribers.restore');
    Route::get('/subscribers', fn () => redirect()->route('filament.'.$staffPanelResourceRoute().'.resources.subscribers.index'))->middleware(EnsureRolePermission::class.':subscribers:view')->name('subscribers.index');
    Route::get('/subscribers/import-template', [NetworkCsvTemplateController::class, 'subscribers'])->middleware(EnsureRolePermission::class.':subscribers:create')->name('subscribers.import-template');
    Route::resource('/subscribers', SubscriberController::class)->only(['store', 'update', 'destroy'])
        ->middlewareFor('store', EnsureRolePermission::class.':subscribers:create')
        ->middlewareFor('update', EnsureRolePermission::class.':subscribers:edit')
        ->middlewareFor('destroy', EnsureRolePermission::class.':subscribers:archive');
});

Route::get('/subscriber-applications/{subscriberApplication}/documents/{group}/{index}', [SubscriberApplicationDocumentController::class, 'download'])
    ->middleware(['auth', EnsureRolePermission::class.':subscribers'])
    ->whereNumber('index')
    ->name('subscriber-applications.documents.download');
Route::get('/subscriber-applications/{subscriberApplication}/documents/{group}/{index}/preview', [SubscriberApplicationDocumentController::class, 'preview'])
    ->middleware(['auth', EnsureRolePermission::class.':subscribers'])
    ->whereNumber('index')
    ->name('subscriber-applications.documents.preview');
Route::get('/subscriber-applications/{subscriberApplication}/signature', [SubscriberApplicationDocumentController::class, 'downloadSignature'])
    ->middleware(['auth', EnsureRolePermission::class.':subscribers'])
    ->name('subscriber-applications.signature.download');
Route::get('/subscriber-applications/{subscriberApplication}/signature/preview', [SubscriberApplicationDocumentController::class, 'previewSignature'])
    ->middleware(['auth', EnsureRolePermission::class.':subscribers'])
    ->name('subscriber-applications.signature.preview');
