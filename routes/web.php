<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LeaseContractController;
use App\Http\Controllers\Api\InquiryController;
use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PenaltyController;
use App\Http\Controllers\Api\DamageController;
use App\Http\Controllers\Api\BillingController;
use App\Http\Controllers\Api\PublicController;
use App\Http\Controllers\Api\TenantPortalController;
use App\Http\Controllers\VacancyController;
use App\Http\Controllers\VrTourController;
use App\Http\Controllers\TenantOnboardingController;
use App\Http\Controllers\DelinquencyController;
use App\Http\Controllers\TenantDelinquencyController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\Auth\PasswordResetCodeController;
use App\Http\Controllers\DormitoryProfileController;
use App\Http\Controllers\AdminPrivilegeController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TenantTicketController;
use App\Http\Controllers\DelinquencyTestingController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\TenantMoveOutController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\ReviewModerationController;
use App\Http\Controllers\PlatformController;

/*
|--------------------------------------------------------------------------
| PUBLIC PAGES
|--------------------------------------------------------------------------
*/

// Generic NEST.PH platform landing: pick a dormitory, or request NEST.PH for your own.
Route::get('/', [PlatformController::class, 'landing'])->name('platform');
Route::post('/partner-requests', [PlatformController::class, 'storePartnerRequest'])
    ->middleware(['throttle:5,10', 'turnstile'])->name('platform.partner-request');

// NEST.PH team (platform_admin role): log in and review owner requests.
Route::get('/login/platform', fn () => view('loginplatform'))->name('login.platform');
Route::post('/platform/login', [AuthController::class, 'login'])->middleware('turnstile');
Route::middleware(['auth', 'platform'])->group(function () {
    Route::get('/platform', [PlatformController::class, 'dashboard'])->name('platform.dashboard');
    Route::patch('/platform/requests/{partnerRequest}', [PlatformController::class, 'updatePartnerRequest'])->name('platform.requests.update');
});

// Pureza Station Dormitory's own homepage (the first dorm running on NEST.PH).
Route::get('/pureza-station', [PublicController::class, 'home'])->name('home');

Route::get('/rooms', function () {
    return view('publicrooms');
})->name('public.rooms');

Route::get('/vr-tour', function () {
    return view('publicvr');
})->name('public.vr');

Route::get('/dorm-info', [PublicController::class, 'dormInfoPage'])->name('public.dorminfo');
Route::get('/dorm-info/policies-file', [PublicController::class, 'policiesFileView'])->name('public.dorminfo.file');
Route::get('/dorm-info/policies-file/download', [PublicController::class, 'policiesFileDownload'])->name('public.dorminfo.download');


Route::get('/inquire', function () {
    return view('publicinquiry');
})->name('public.inquiry');

Route::get('/apply', [PublicController::class, 'applyPage'])->name('public.apply');

Route::prefix('public-api')->group(function () {
    Route::get('/rooms', [PublicController::class, 'rooms']);
    Route::get('/rooms/{room}', [PublicController::class, 'room']);
    Route::get('/rooms/{room}/beds', [PublicController::class, 'roomBeds']);
    Route::get('/rooms/{room}/vr-tour', [PublicController::class, 'roomVrTour']);
    Route::get('/vr-tours', [PublicController::class, 'vrTours']);
    Route::get('/dorm-info', [PublicController::class, 'dormInfo']);
    Route::get('/filter-options', [PublicController::class, 'filterOptions']);
});

/*
|--------------------------------------------------------------------------
| AUTH
|--------------------------------------------------------------------------
*/

Route::get('/login/tenant', function () {
    return view('logintenant');
})->name('login.tenant');

Route::get('/login/admin', function () {
    return view('loginadmin');
})->name('login.admin');

// 'turnstile' = Cloudflare bot check (see App\Http\Middleware\VerifyTurnstile).
Route::post('/tenant/login', [AuthController::class, 'login'])->middleware('turnstile');
Route::post('/admin/login', [AuthController::class, 'login'])->middleware('turnstile');

Route::get('/passwords', function () {
    return view('passwords');
})->name('passwords');

Route::post('/password/send-code', [PasswordResetCodeController::class, 'send'])->middleware(['throttle:5,1', 'turnstile'])->name('password.code.send');
Route::post('/password/verify-code', [PasswordResetCodeController::class, 'verify'])->middleware('throttle:5,1')->name('password.code.verify');
Route::post('/password/reset-code', [PasswordResetCodeController::class, 'reset'])->middleware('throttle:5,1')->name('password.code.reset');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'movein.check', 'moveout.check', 'delinquency.check'])
    ->name('dashboard');

Route::middleware(['auth', 'moveout.check', 'delinquency.check'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'movein.check', 'moveout.check', 'delinquency.check'])->group(function () {
    Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::get('/announcements/{announcement}/comments', [AnnouncementController::class, 'comments'])->name('announcements.comments.index');
    Route::post('/announcements/{announcement}/comments', [AnnouncementController::class, 'storeComment'])->name('announcements.comments.store');
});
/*
|--------------------------------------------------------------------------
| ADMIN
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'admin', 'admin.access'])->group(function () {
    // Admin's own account: name, email, password (top-bar profile menu > Settings).
    Route::get('/settings', [\App\Http\Controllers\AdminSettingsController::class, 'show'])->name('admin.settings');
    Route::patch('/settings/profile', [\App\Http\Controllers\AdminSettingsController::class, 'updateProfile'])->name('admin.settings.profile');
    Route::post('/settings/avatar', [\App\Http\Controllers\AdminSettingsController::class, 'uploadAvatar'])->name('admin.settings.avatar');
    Route::delete('/settings/avatar', [\App\Http\Controllers\AdminSettingsController::class, 'deleteAvatar']);
    Route::get('/admin/add-floor', [VacancyController::class, 'index'])->name('admin.addfloor');
    Route::get('/vacancy-monitoring', [VacancyController::class, 'index'])->name('vacancy.index');

    Route::post('/vacancy/rooms', [VacancyController::class, 'storeRoom'])->name('vacancy.rooms.store');
    Route::put('/vacancy/rooms/{room}', [VacancyController::class, 'updateRoom'])->name('vacancy.rooms.update');
    Route::delete('/vacancy/rooms/{room}', [VacancyController::class, 'destroyRoom'])->name('vacancy.rooms.destroy');
    Route::delete('/vacancy/floors/{floorNumber}', [VacancyController::class, 'destroyFloor'])->name('vacancy.floors.destroy');
    Route::patch('/vacancy/beds/{bed}', [VacancyController::class, 'updateBedStatus'])->name('vacancy.beds.update');

    Route::get('/vr-management', [VacancyController::class, 'vrIndex'])->name('vr.index');
    Route::patch('/vacancy/rooms/{room}/vr-info', [VacancyController::class, 'updateVrInfo']);

    // --- Application review (Week 4, Thu) ---
    Route::get('/applications', [ApplicationController::class, 'page'])->name('applications.index');
    Route::post('/applications/{application}/approve', [ApplicationController::class, 'approve']);
    Route::post('/applications/{application}/reject', [ApplicationController::class, 'reject']);
    Route::post('/applications/{application}/request-reapplication', [ApplicationController::class, 'requestReapplication']);

    // --- Billing and Payments (admin review of pending payment proofs) ---
    Route::get('/payments', [PaymentController::class, 'page'])->name('payments.index');
    Route::get('/payments/{payment}/receipt', [PaymentController::class, 'receiptPdf']);
    Route::post('/payments/{payment}/approve', [PaymentController::class, 'approveProof']);
    Route::post('/payments/{payment}/reject', [PaymentController::class, 'rejectProof']);
    Route::get('/billing/tenants/{tenant}/statements', [PaymentController::class, 'outstandingStatementsForTenant']);
    Route::post('/billing/{billingStatement}/payments/cash', [PaymentController::class, 'recordCash']);
    Route::post('/billing/generate', [BillingController::class, 'generate']);
    Route::post('/billing/{billingStatement}/attach-penalties', [BillingController::class, 'attachPenalties']);
    
    // --- Inquiry management (Week 4, Mon) ---
    Route::get('/inquiries', [InquiryController::class, 'page'])->name('inquiries.index');
    Route::post('/inquiries/{inquiry}/reply', [InquiryController::class, 'reply']);
    Route::patch('/inquiries/{inquiry}/status', [InquiryController::class, 'updateStatus']);

    Route::post('/vacancy/rooms/{room}/photos', [VacancyController::class, 'storeRoomPhotos']);
    Route::delete('/vacancy/rooms/{room}/photos/{photo}', [VacancyController::class, 'deleteRoomPhoto']);
    Route::post('/vacancy/rooms/{room}/photos/reorder', [VacancyController::class, 'reorderRoomPhotos']);

    // Multi-scene VR tour: panorama scenes + click-to-place hotspots. Driven
    // by the VR Management page's edit view.
    Route::post('/vr-tours/rooms/{room}/scenes', [VrTourController::class, 'storeScene']);
    Route::patch('/vr-tours/scenes/{scene}', [VrTourController::class, 'updateScene']);
    Route::patch('/vr-tours/scenes/{scene}/view', [VrTourController::class, 'updateSceneView']);
    Route::post('/vr-tours/scenes/{scene}/photo', [VrTourController::class, 'replaceScenePhoto']);
    Route::post('/vr-tours/scenes/{scene}/default', [VrTourController::class, 'setDefaultScene']);
    Route::delete('/vr-tours/scenes/{scene}', [VrTourController::class, 'destroyScene']);
    Route::post('/vr-tours/scenes/{scene}/hotspots', [VrTourController::class, 'storeHotspot']);
    Route::delete('/vr-tours/hotspots/{hotspot}', [VrTourController::class, 'destroyHotspot']);

    // --- Lease contracts (Week 4, Wed) ---
    // Mirrors the /api/lease-contracts endpoints but under session auth, so
    // the Blade page can call them directly like the other admin screens do.
    Route::get('/lease-contracts', [LeaseContractController::class, 'page'])->name('contracts.index');
    Route::post('/lease-contracts', [LeaseContractController::class, 'store']);
     Route::get('/lease-contracts/tenants/search', [LeaseContractController::class, 'searchTenants']);
    Route::patch('/lease-contracts/{leaseContract}/renew', [LeaseContractController::class, 'renew']);
    Route::post('/lease-contracts/{leaseContract}/sign', [LeaseContractController::class, 'submitSigned']);
    Route::patch('/lease-contracts/{leaseContract}/not-applicable', [LeaseContractController::class, 'markNotApplicable']);
    Route::patch('/lease-contracts/{leaseContract}/terminate', [LeaseContractController::class, 'terminate']);
    Route::post('/lease-contracts/{leaseContract}/notarized', [LeaseContractController::class, 'uploadNotarized']);
    Route::get('/lease-contracts/{leaseContract}/notarized', [LeaseContractController::class, 'viewNotarized'])->name('contracts.notarized');
    Route::patch('/lease-contracts/{leaseContract}/notarized/approve', [LeaseContractController::class, 'approveNotarized']);
    Route::patch('/lease-contracts/{leaseContract}/notarized/reject', [LeaseContractController::class, 'rejectNotarized']);
    Route::get('/tenants/{tenant}/active-lease', [LeaseContractController::class, 'activeLeaseForTenant']);
    Route::get('/lease-contracts/tenants/{tenant}', [LeaseContractController::class, 'forTenant'])->whereNumber('tenant');

    // --- Penalties & Damages (Week 5, Wed + Thu) ---
    Route::get('/penalties', [PenaltyController::class, 'index']);
    Route::post('/penalties', [PenaltyController::class, 'store']);
    Route::patch('/penalties/{penalty}/waive', [PenaltyController::class, 'waive']);
    Route::patch('/penalties/{penalty}/reinstate', [PenaltyController::class, 'reinstate']);
    Route::patch('/penalties/{penalty}', [PenaltyController::class, 'update']);
    Route::delete('/penalties/{penalty}', [PenaltyController::class, 'destroy']);
    Route::post('/damages', [DamageController::class, 'store']);

    // --- Delinquency Escalation (Week 6, Mon-Tue) ---
    // Dashboard/tenant-list page plus Table 28's admin override action
    // (Pause / Unpause / Reset to Stage 1 / Clear).
    Route::get('/delinquency', [DelinquencyController::class, 'page'])->name('delinquency.index');
    Route::get('/delinquency/report.pdf', [DelinquencyController::class, 'downloadReport'])->name('delinquency.report');
    Route::post('/delinquency/{tenant}/override', [DelinquencyController::class, 'override']);
    Route::get('/delinquency/{tenant}/history', [DelinquencyController::class, 'history']);
    // --- Delinquency Escalation Testing Tools (dev/demo only, not a manuscript use case) ---
    Route::get('/delinquency-testing/tenants', [DelinquencyTestingController::class, 'index']);
    Route::post('/delinquency-testing/{tenant}/escalate', [DelinquencyTestingController::class, 'escalate']);
    // Testing Tools on Payments / Applications / Tickets / Delinquency: move a record's clock or run a daily job now.
    Route::get('/demo-tools/{tool}/items', [\App\Http\Controllers\DemoToolsController::class, 'items']);
    Route::post('/demo-tools/{tool}/{action}', [\App\Http\Controllers\DemoToolsController::class, 'run']);

    // --- Delinquency Escalation (Week 6, Thu) ---
    // Table 26 step 8 (download the system-generated Stage 5 demand
    // letter) and Table 50 (admin-triggered Issue Eviction Notice, only
    // available once a tenant has actually reached Stage 6/Blacklisted --
    // see DelinquencyController::issueEvictionNotice() for the gate).
    Route::get('/delinquency/{tenant}/demand-letter', [DelinquencyController::class, 'downloadDemandLetter']);
    Route::post('/delinquency/{tenant}/eviction-notice', [DelinquencyController::class, 'issueEvictionNotice']);
    Route::get('/delinquency/{tenant}/eviction-notice', [DelinquencyController::class, 'downloadEvictionNotice']);

    // --- Tenant Manager (Manage Tenant Records / Add New Tenant / Deactivate) ---
    Route::get('/admin/notifications', [\App\Http\Controllers\AdminNotificationController::class, 'index'])->name('admin.notifications');
    Route::post('/admin/notifications/read', [\App\Http\Controllers\AdminNotificationController::class, 'markRead'])->name('admin.notifications.read');
    Route::get('/tenant-manager', [TenantController::class, 'page'])->name('tenant-manager.index');
    Route::get('/tenant-manager/{tenant}', [TenantController::class, 'show']);
    Route::get('/tenant-manager/{tenant}/payments', [TenantController::class, 'paymentHistory']);
    Route::get('/tenant-manager/{tenant}/activity', [TenantController::class, 'activity']);
    Route::post('/tenant-manager', [TenantController::class, 'store']);
    Route::post('/tenant-manager/{tenant}', [TenantController::class, 'update']);
    Route::post('/tenant-manager/{tenant}/status', [TenantController::class, 'setStatus']);
    Route::post('/tenant-manager/{tenant}/deposit-refund', [TenantController::class, 'recordDepositRefund']);
    Route::get('/tenant-manager/{tenant}/statement-of-account', [TenantController::class, 'statementOfAccountPdf']);

    // --- Tickets (View and Manage Tickets / Priority / Escalation — Tables 33, 39, 40) ---
    Route::get('/tickets', [TicketController::class, 'page'])->name('tickets.index');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show']);
    Route::patch('/tickets/{ticket}', [TicketController::class, 'update']);

    Route::get('/activity-log', [DashboardController::class, 'activityLog'])->name('activity-log.index');

    // --- Reports (Table 36 — Generate Reports) ---
    Route::get('/reports', [ReportController::class, 'page'])->name('reports.index');
    Route::get('/reports/occupancy', [ReportController::class, 'occupancy']);
    Route::get('/reports/financial', [ReportController::class, 'financial']);
    Route::get('/reports/forecast', [ReportController::class, 'forecast']);
    Route::get('/reports/export', [ReportController::class, 'export']);
    Route::get('/reports/daily', [ReportController::class, 'daily']);
    // Itemized expenses with receipts, and recurring schedules (Pureza revision 2026-11-14)
    Route::get('/reports/expenses', [ReportController::class, 'showExpenses']);
    Route::post('/reports/expenses', [ReportController::class, 'storeExpense']);
    Route::post('/reports/expenses/{expense}', [ReportController::class, 'updateExpense']);
    Route::delete('/reports/expenses/{expense}', [ReportController::class, 'destroyExpense']);
    Route::patch('/reports/recurring-expenses/{recurring}', [ReportController::class, 'toggleRecurring']);
    Route::delete('/reports/recurring-expenses/{recurring}', [ReportController::class, 'destroyRecurring']);

    // --- Dormitory Profile (Manage Dormitory Profile, Table 38) ---
    Route::get('/dormitory-profile', [DormitoryProfileController::class, 'page'])->name('dormitory-profile.index');
    Route::post('/dormitory-profile', [DormitoryProfileController::class, 'updateProfile'])->name('dormitory-profile.update');
    Route::post('/dormitory-profile/cover-photo', [DormitoryProfileController::class, 'uploadCoverPhoto'])->name('dormitory-profile.cover-photo');
    Route::post('/dormitory-profile/hero-photos', [DormitoryProfileController::class, 'uploadHeroPhoto'])->name('dormitory-profile.hero-photos');
    Route::delete('/dormitory-profile/hero-photos/{name}', [DormitoryProfileController::class, 'deleteHeroPhoto'])->where('name', '[A-Za-z0-9._-]+');
    Route::post('/dormitory-profile/hero-panorama', [DormitoryProfileController::class, 'uploadHeroPanorama'])->name('dormitory-profile.hero-panorama');
    Route::delete('/dormitory-profile/hero-panorama', [DormitoryProfileController::class, 'deleteHeroPanorama']);
    Route::post('/dormitory-profile/location', [DormitoryProfileController::class, 'updateLocation'])->name('dormitory-profile.location');
    Route::post('/dormitory-profile/brand-logo', [DormitoryProfileController::class, 'uploadBrandLogo'])->name('dormitory-profile.brand-logo');
    Route::post('/dormitory-profile/brand-color', [DormitoryProfileController::class, 'updateBrandColor'])->name('dormitory-profile.brand-color');
    Route::post('/dormitory-profile/background-color', [DormitoryProfileController::class, 'updateBackgroundColor'])->name('dormitory-profile.background-color');
    Route::post('/dormitory-profile/business-permit', [DormitoryProfileController::class, 'uploadBusinessPermit'])->name('dormitory-profile.business-permit');
    Route::delete('/dormitory-profile/business-permit', [DormitoryProfileController::class, 'deleteBusinessPermit']);
    Route::post('/dormitory-profile/bir-registration', [DormitoryProfileController::class, 'uploadBirRegistration'])->name('dormitory-profile.bir-registration');
    Route::delete('/dormitory-profile/bir-registration', [DormitoryProfileController::class, 'deleteBirRegistration']);
    Route::post('/dormitory-profile/amenities/{amenity}/toggle', [DormitoryProfileController::class, 'toggleAmenity']);
    Route::post('/dormitory-profile/house-rules', [DormitoryProfileController::class, 'storeHouseRule'])->name('dormitory-profile.house-rules.store');
    Route::patch('/dormitory-profile/house-rules/{houseRule}', [DormitoryProfileController::class, 'updateHouseRule']);
    Route::delete('/dormitory-profile/house-rules/{houseRule}', [DormitoryProfileController::class, 'destroyHouseRule']);
    // Rental policy, room types and other charges: the terms printed on the
    // documents applicants sign, and what billing follows.
    Route::post('/dormitory-profile/policy', [DormitoryProfileController::class, 'updatePolicy']);
    // Admin-only preview of the blank documents. Not public: the Payments and
    // Fees Schedule lists the owner's bank/GCash accounts, and the Agreement is
    // a personal contract. Only the Rules are public (Dorm Info page).
    Route::get('/dormitory-profile/documents/{document}', [DormitoryProfileController::class, 'previewDocument'])
        ->whereIn('document', array_keys(\App\Services\TenancyDocuments::DOCUMENTS))
        ->name('dormitory-profile.documents');
    // The owner's own PDF in place of a generated document.
    Route::post('/dormitory-profile/documents/{document}', [DormitoryProfileController::class, 'uploadDocument'])
        ->whereIn('document', array_keys(\App\Services\TenancyDocuments::DOCUMENTS))
        ->name('dormitory-profile.documents.upload');
    Route::delete('/dormitory-profile/documents/{document}', [DormitoryProfileController::class, 'deleteDocument'])
        ->whereIn('document', array_keys(\App\Services\TenancyDocuments::DOCUMENTS));
    Route::post('/dormitory-profile/room-types', [DormitoryProfileController::class, 'storeRoomType']);
    Route::patch('/dormitory-profile/room-types/{roomType}', [DormitoryProfileController::class, 'updateRoomType']);
    Route::delete('/dormitory-profile/room-types/{roomType}', [DormitoryProfileController::class, 'destroyRoomType']);
    Route::post('/dormitory-profile/charges', [DormitoryProfileController::class, 'storeCharge']);
    Route::patch('/dormitory-profile/charges/{charge}', [DormitoryProfileController::class, 'updateCharge']);
    Route::delete('/dormitory-profile/charges/{charge}', [DormitoryProfileController::class, 'destroyCharge']);
    Route::post('/dormitory-profile/payment-methods', [\App\Http\Controllers\PaymentMethodController::class, 'store']);
    Route::post('/dormitory-profile/payment-methods/{paymentMethod}', [\App\Http\Controllers\PaymentMethodController::class, 'update']);
    Route::delete('/dormitory-profile/payment-methods/{paymentMethod}', [\App\Http\Controllers\PaymentMethodController::class, 'destroy']);

        // --- Review Moderation (card on the Dormitory Profile page) ---
    Route::post('/dormitory-profile/reviews/rescan', [ReviewModerationController::class, 'rescan'])->name('dormitory-profile.reviews.rescan');
    Route::patch('/dormitory-profile/reviews/{review}/publish', [ReviewModerationController::class, 'publish']);
    Route::patch('/dormitory-profile/reviews/{review}/hide', [ReviewModerationController::class, 'hide']);
    Route::patch('/dormitory-profile/reviews/{review}/remove', [ReviewModerationController::class, 'remove']);
    
    Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
    Route::delete('/announcements/comments/{comment}', [AnnouncementController::class, 'destroyComment'])->name('announcements.comments.destroy');
    Route::patch('/announcements/{announcement}/restrict', [AnnouncementController::class, 'toggleRestrict'])->name('announcements.restrict');
});

Route::middleware(['auth', 'admin', 'privileges'])->group(function () {
    Route::get('/admin-privileges', [AdminPrivilegeController::class, 'index'])->name('admin-privileges.index');
    Route::post('/admin-privileges', [AdminPrivilegeController::class, 'store'])->name('admin-privileges.store');
    Route::patch('/admin-privileges/{user}/privileges', [AdminPrivilegeController::class, 'updatePrivileges'])->name('admin-privileges.privileges.update');
    Route::patch('/admin-privileges/{user}/revoke', [AdminPrivilegeController::class, 'revoke'])->name('admin-privileges.revoke');
});

/*
|--------------------------------------------------------------------------
| TENANT
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'tenant', 'movein.check', 'moveout.check', 'delinquency.check'])->group(function () {
    Route::get('/billing', function (Illuminate\Http\Request $request) {
        $tenant = $request->attributes->get('tenant') ?? $request->user()->tenant;
        $dormProfile = \App\Models\DormitoryProfile::current();

        // Preview of the next statement at today's room prices. Not a
        // charge -- nothing reaches the balance until a bill is generated.
        $contract = $tenant->activeContract()->with('bed.room')->first();
        $nextBill = null;
        if ($contract && $contract->bed?->room) {
            [$utilities, $wifi] = $contract->bed->room->utilityShares();
            // Same rule as BillingController: included items aren't billed.
            $utilitiesIncluded = $dormProfile->water_included && $dormProfile->electricity_included;
            $wifiIncluded = (bool) $dormProfile->wifi_included;
            $utilities = $utilitiesIncluded ? 0 : $utilities;
            $wifi = $wifiIncluded ? 0 : $wifi;
            $nextBill = [
                'rent' => (float) $contract->monthly_rate,
                'utilities' => $utilities,
                'wifi' => $wifi,
                'utilities_included' => $utilitiesIncluded,
                'wifi_included' => $wifiIncluded,
                'total' => (float) $contract->monthly_rate + $utilities + $wifi,
            ];
        }

        // Pay rent ahead card: the choices (1 to 3 months), or why not.
        // An unfinished pay-ahead is read from the bill list by the page.
        $payAheadOptions = \App\Services\PayAhead::optionsFor($tenant);
        $payAhead = $payAheadOptions['contract'] ? [
            'blocked' => $payAheadOptions['blocked'],
            'unused_credit' => $payAheadOptions['unused_credit'],
            'options' => collect($payAheadOptions['periods'])->values()->map(fn ($period, $i) => [
                'months' => $i + 1,
                'amount' => round($payAheadOptions['rate'] * ($i + 1), 2),
                'label' => \App\Services\PayAhead::label($payAheadOptions['periods'][0][0], $period[1]),
            ]),
        ] : null;

        return view('tenantbilling', [
            'tenant' => $tenant,
            'nextBill' => $nextBill,
            'payAhead' => $payAhead,
            'paymentMethods' => \App\Models\PaymentMethod::ordered()->map->toClientArray()->values(),
            'portalRestricted' => (bool) $tenant->portal_restricted,
            'isBlacklisted' => (bool) $tenant->is_blacklisted,
            'dormContactEmail' => $dormProfile->contact_email,
            'dormContactNumber' => $dormProfile->contact_number,
        ]);
    })->name('tenant.billing');

    Route::get('/account', function (Illuminate\Http\Request $request) {
        $tenant = $request->attributes->get('tenant') ?? $request->user()->tenant;
        $tenant->load('activeContract.bed.room.floor');

        $contract = $tenant->activeContract;

        // Prefer the lease's own signed document; fall back to the
        // tenant's onboarding-signed contract if the lease itself
        // hasn't had one uploaded yet.
        $contractDocumentPath = null;
        if ($contract && $contract->esign_status === 'signed' && $contract->signed_document_url) {
            $contractDocumentPath = $contract->signed_document_url;
        } elseif ($tenant->signed_contract_path) {
            $contractDocumentPath = $tenant->signed_contract_path;
        }

        return view('tenantaccount', [
            'tenant' => $tenant,
            'contract' => $contract,
            'notarizationRequired' => \App\Models\DormitoryProfile::current()->notarization_required,
            'contractDocumentUrl' => $contractDocumentPath
                ? \Illuminate\Support\Facades\Storage::disk('public')->url($contractDocumentPath)
                : null,
        ]);
    })->name('tenant.account');

    // Tenant changes their own profile picture (their 2x2 ID picture). The
    // page crops it to a square before upload. The old file is kept on
    // purpose: the original application may still point at the same file.
    Route::post('/account/photo', function (Illuminate\Http\Request $request) {
        $tenant = $request->attributes->get('tenant') ?? $request->user()->tenant;
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'photo.max' => 'The picture is too large. Please use one under 5 MB.',
            'photo.image' => 'Please choose a picture (JPG, PNG or WebP).',
        ]);

        $tenant->update(['id_photo_path' => $request->file('photo')->store('id-photos', 'public')]);

        return response()->json(['message' => 'Profile picture updated.', 'url' => $tenant->fresh()->id_photo_url]);
    })->name('tenant.account.photo');

    // The tenant's own notarized contract (private file). Only the lease
    // that belongs to this tenant can be opened.
    Route::get('/account/notarized-contract', function (Illuminate\Http\Request $request) {
        $tenant = $request->attributes->get('tenant') ?? $request->user()->tenant;
        $contract = $tenant?->contracts()
            ->whereIn('status', ['active', 'expiring_soon'])
            ->whereNotNull('notarized_document_path')
            ->latest()
            ->first();

        abort_unless($contract, 404);

        return LeaseContractController::streamNotarized($contract);
    })->name('tenant.notarized-contract');

    // Tenant submits their own notarized copy. It waits for admin review
    // (like a proof of payment); an approved copy can't be replaced here.
    Route::post('/account/notarized-contract', function (Illuminate\Http\Request $request) {
        $tenant = $request->attributes->get('tenant') ?? $request->user()->tenant;

        if (! \App\Models\DormitoryProfile::current()->notarization_required) {
            return response()->json(['message' => 'This dorm does not require a notarized contract.'], 409);
        }

        $contract = $tenant?->contracts()
            ->whereIn('status', ['active', 'expiring_soon'])
            ->latest()
            ->first();

        if (! $contract) {
            return response()->json(['message' => 'You have no active lease contract to attach this to.'], 409);
        }

        if ($contract->notarized_status === 'approved') {
            return response()->json(['message' => 'Your notarized copy is already approved. Ask the admin if it needs to be replaced.'], 409);
        }

        $request->validate([
            'notarized_document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            'notarized_document.required' => 'Choose the scan or photo of your notarized contract.',
            'notarized_document.mimes' => 'Upload a PDF, JPG or PNG file.',
            'notarized_document.max' => 'That file is over 10 MB. Upload a smaller scan.',
        ]);

        LeaseContractController::storeNotarized($contract, $request->file('notarized_document'), 'submitted');

        return response()->json(['message' => 'Notarized copy submitted. The admin will review it.']);
    })->name('tenant.notarized-contract.upload');

    // Use Case Report — Pay Move-In Fees (welcome + payment-type +
    // payment-method + payment/proof-upload screens; the admin review queue
    // is separate, not-yet-built work).
    Route::get('/move-in', [TenantOnboardingController::class, 'welcome'])->name('tenant.movein.welcome');
    Route::get('/move-in/pending', [TenantOnboardingController::class, 'pendingVerification'])->name('tenant.movein.pending');
    Route::get('/move-in/payment-type', [TenantOnboardingController::class, 'paymentType'])->name('tenant.movein.payment-type');
    Route::post('/move-in/payment-type', [TenantOnboardingController::class, 'storePaymentType'])->name('tenant.movein.payment-type.store');
    Route::get('/move-in/payment-method', [TenantOnboardingController::class, 'paymentMethod'])->name('tenant.movein.payment-method');
    Route::post('/move-in/payment-method', [TenantOnboardingController::class, 'storePaymentMethod'])->name('tenant.movein.payment-method.store');
    Route::get('/move-in/payment', [TenantOnboardingController::class, 'payment'])->name('tenant.movein.payment');

    Route::prefix('my/billing')->group(function () {
        Route::get('/summary', [TenantPortalController::class, 'me']);
        Route::get('/bills', [TenantPortalController::class, 'myBills']);
        Route::get('/bills/{billingStatement}', [TenantPortalController::class, 'showBill']);
        Route::post('/bills/{billingStatement}/payment-proof', [TenantPortalController::class, 'submitProof'])->name('tenant.billing.payment-proof');
        Route::post('/pay-ahead', [TenantPortalController::class, 'startPayAhead']);
        Route::delete('/pay-ahead/{billingStatement}', [TenantPortalController::class, 'cancelPayAhead']);
        Route::get('/penalties', [TenantPortalController::class, 'myPenalties']);
        Route::get('/payments/{payment}/receipt', [TenantPortalController::class, 'receiptPdf'])->name('tenant.billing.receipt');
        Route::get('/statement-of-account', [TenantPortalController::class, 'statementOfAccountPdf'])->name('tenant.statement-of-account');
    });

    // --- Notification panel (v39) ---
    Route::get('/my/notifications', [\App\Http\Controllers\TenantNotificationController::class, 'index'])->name('tenant.notifications');
    Route::patch('/my/notifications/{notification}/read', [\App\Http\Controllers\TenantNotificationController::class, 'markRead']);
    Route::post('/my/notifications/read-all', [\App\Http\Controllers\TenantNotificationController::class, 'markAllRead']);

    // --- Delinquency Escalation (Week 6, Tenant Side) ---
    Route::get('/my/delinquency', [TenantDelinquencyController::class, 'page'])->name('tenant.delinquency');
    Route::get('/my/delinquency/demand-letter', [TenantDelinquencyController::class, 'downloadDemandLetter'])->name('tenant.delinquency.demand-letter');

    Route::get('/my/tickets', [TenantTicketController::class, 'page'])->name('tenant.tickets');
    Route::post('/my/tickets', [TenantTicketController::class, 'store']);
    Route::post('/my/tickets/suggest-category', [TenantTicketController::class, 'suggestCategory'])->middleware('throttle:60,1');
    Route::post('/my/tickets/{ticket}/reply', [TenantTicketController::class, 'reply']);

    Route::post('/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::get('/moved-out', [TenantMoveOutController::class, 'show'])->name('tenant.moveout');
});

require __DIR__.'/auth.php';
