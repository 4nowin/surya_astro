<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ApiController;
use App\Http\Controllers\Api\AstrologerController;
use App\Http\Controllers\Api\AdminAuthController;
use App\Http\Controllers\Api\AppointmentApiController;
use App\Http\Controllers\Api\AstrologyApiController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AvailabilityApiController;
use App\Http\Controllers\Api\ConsultationApiController;
use App\Http\Controllers\Api\JajmanApiController;
use App\Http\Controllers\Api\JajmanKundliReportApiController;
use App\Http\Controllers\Api\ProfessionalInvoiceApiController;
use App\Http\Controllers\Api\ProfessionalPaymentApiController;
use App\Http\Controllers\Api\ProfessionalPublicProfileApiController;
use App\Http\Controllers\Api\ProfessionalServiceApiController;
use App\Http\Controllers\Api\PublicBookingApiController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\PoojaController;
use App\Http\Controllers\Api\HoroscopeController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\ChatApiController;
use App\Http\Controllers\Api\AstrologerChatController;
use App\Http\Controllers\Api\FirebaseChatController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\SendNotificationController;
use App\Http\Controllers\Api\AstrologyProfileController;
use App\Http\Controllers\Api\CalculationStatusController;
use App\Http\Controllers\Api\DailyPanchangController;
use App\Http\Controllers\Api\DailyHoroscopeApiController;
use App\Http\Controllers\Api\KundliApiController;
use App\Http\Controllers\Api\KundliReportDeliveryController;
use App\Http\Controllers\Api\ConsumerServiceApiController;
use App\Http\Controllers\Api\ServiceOrderAttachmentController;
use App\Http\Controllers\Api\ProfessionalServiceOrderApiController;
use App\Http\Controllers\Api\PersonalizedInsightsApiController;
use App\Http\Controllers\Api\GeoController;
use Carbon\Carbon;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Legacy broadcast routes secured behind authentication
Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('{lang?}/horoscope-notification', [SendNotificationController::class, "sendHoroscopeNotification"]);
    Route::post('{lang?}/pooja-notification', [SendNotificationController::class, "sendPoojaNotification"]);
    Route::post('{lang?}/astrologer-notification', [SendNotificationController::class, "sendAstrologerNotification"]);
    Route::post('{lang?}/donation-notification', [SendNotificationController::class, "sendDonationNotification"]);
});


Route::get('/enquiry', [ApiController::class, "inquiry"]);
Route::get('{id}/products', [ApiController::class, "products"]);
Route::get('{lang?}/poojas', [PoojaController::class, "index"])->where('lang', 'en|hi');
Route::get('{lang?}/home-poojas', [PoojaController::class, 'homePoojas'])->where('lang', 'en|hi');
Route::get('{lang?}/horoscopes', [HoroscopeController::class, 'index'])->where('lang', 'en|hi');
Route::get('{lang?}/home-horoscopes', [HoroscopeController::class, 'homeHoroscope'])->where('lang', 'en|hi');

Route::get('{lang?}/astrologers', [AstrologerController::class, 'index'])->where('lang', 'en|hi');
Route::get('/astrologers/{id}/reviews', [ReviewController::class, 'index']);

// 🌟 Public Service Monetization Discovery
Route::get('{lang?}/services', [ConsumerServiceApiController::class, 'getAllServices'])->where('lang', 'en|hi');
Route::get('/services', [ConsumerServiceApiController::class, 'getAllServices']);
Route::get('{lang?}/services/categories', [ConsumerServiceApiController::class, 'getCategories'])->where('lang', 'en|hi');
Route::get('/services/categories', [ConsumerServiceApiController::class, 'getCategories']);
Route::get('{lang?}/services/providers', [ConsumerServiceApiController::class, 'getProviders'])->where('lang', 'en|hi');
Route::get('/services/providers', [ConsumerServiceApiController::class, 'getProviders']);
Route::get('{lang?}/services/{id}', [ConsumerServiceApiController::class, 'getServiceDetail'])->where('id', '[0-9]+')->where('lang', 'en|hi');
Route::get('/services/{id}', [ConsumerServiceApiController::class, 'getServiceDetail'])->where('id', '[0-9]+');
Route::get('{lang?}/astrologers/{id}/services', [ConsumerServiceApiController::class, 'getAstrologerServices'])->where('lang', 'en|hi');
Route::get('/astrologers/{id}/services', [ConsumerServiceApiController::class, 'getAstrologerServices']);
Route::get('{lang?}/astrologers/{id}/availability', [ConsumerServiceApiController::class, 'getAstrologerAvailability'])->where('lang', 'en|hi');
Route::get('/astrologers/{id}/availability', [ConsumerServiceApiController::class, 'getAstrologerAvailability']);


Route::prefix('astrologer')->group(function () {
    // 🔐 Public Auth Routes
    Route::post('/astro-register', [AdminAuthController::class, 'register']);
    Route::post('/astro-login', [AdminAuthController::class, 'login']);
    Route::post('/auth/google', [AdminAuthController::class, 'loginWithGoogle']);
    Route::post('/auth/verify-email-otp', [AdminAuthController::class, 'verifyEmailOtp']);
    Route::post('/auth/resend-email-otp', [AdminAuthController::class, 'resendEmailOtp'])->middleware('throttle:5,1');

    Route::post('/save-token', [NotificationController::class, 'saveToken']);

    // 🔐 Protected Routes for Astrologers
    Route::middleware(['auth:sanctum', 'role:Astrologer'])->group(function () {
        Route::get('/me', [AdminAuthController::class, 'me']);
        Route::post('/fcm-token', [AdminAuthController::class, 'updateFcmToken']);
        Route::post('/logout', [AdminAuthController::class, 'logout']);

        Route::get('/chat-sessions', [AstrologerChatController::class, 'chatSessions']);
        Route::get('/get-status', [AstrologerChatController::class, 'getStatus']);
        Route::post('/set-online', [AstrologerChatController::class, 'setOnline']);
        Route::post('/toggle-online', [AstrologerChatController::class, 'toggleOnline']);
        Route::get('/chat/astrologer/history', [AstrologerChatController::class, 'getAstrologerChats']);
        Route::post('/chat/ably-token', [ChatApiController::class, 'createAblyToken']);
        Route::post('/chat/message/send', [ChatApiController::class, 'sendMessage']);
        Route::get('/chat/sessions/{sessionId}/messages', [ChatApiController::class, 'getMessages']);
        Route::get('/chat/sessions/{sessionId}/pricing', [ChatApiController::class, 'getSessionPricing']);
        Route::post('/chat/session/end', [ChatApiController::class, 'endSession']);

    // 🔐 Customer Personal Data Sharing Consent
    Route::get('/customer/consent/{adminId}', [\App\Http\Controllers\Api\CustomerConsentApiController::class, 'getConsent']);
    Route::post('/customer/consent', [\App\Http\Controllers\Api\CustomerConsentApiController::class, 'recordConsent']);
    Route::get('/customer/consents', [\App\Http\Controllers\Api\CustomerConsentApiController::class, 'listConsents']);
    Route::post('/customer/consent/withdraw', [\App\Http\Controllers\Api\CustomerConsentApiController::class, 'withdrawConsent']);
        Route::get('/booked-poojas', [AstrologerController::class, 'getBookedPoojas']);
        Route::get('/donations', [AstrologerController::class, 'getDonations']);

        // 📇 Pandit Setu - Jajman CRM Routes
        Route::get('/jajmans/merge/compare', [JajmanApiController::class, 'compareForMerge']);
        Route::post('/jajmans/merge', [JajmanApiController::class, 'merge']);
        Route::apiResource('/jajmans', JajmanApiController::class);
        Route::get('/jajmans/{id}/birth-details', [JajmanApiController::class, 'getBirthDetails']);
        Route::post('/jajmans/{id}/birth-details', [JajmanApiController::class, 'storeBirthDetail']);
        Route::put('/jajmans/{id}/birth-details/{birthDetailId}', [JajmanApiController::class, 'updateBirthDetail']);
        Route::delete('/jajmans/{id}/birth-details/{birthDetailId}', [JajmanApiController::class, 'destroyBirthDetail']);

        Route::get('/jajmans/{id}/family', [JajmanApiController::class, 'getFamily']);
        Route::post('/jajmans/{id}/family', [JajmanApiController::class, 'storeFamily']);
        Route::delete('/jajmans/{id}/family/{relationshipId}', [JajmanApiController::class, 'destroyFamily']);

        Route::get('/jajmans/{id}/notes', [JajmanApiController::class, 'getNotes']);
        Route::post('/jajmans/{id}/notes', [JajmanApiController::class, 'storeNote']);
        Route::put('/jajmans/{id}/notes/{noteId}', [JajmanApiController::class, 'updateNote']);
        Route::delete('/jajmans/{id}/notes/{noteId}', [JajmanApiController::class, 'destroyNote']);

        // 💬 Pandit Setu - Consultations & Conversations
        Route::get('/conversations', [ConsultationApiController::class, 'getConversations']);
        Route::get('/consultations', [ConsultationApiController::class, 'index']);
        Route::post('/consultations', [ConsultationApiController::class, 'store']);

        // 📅 Pandit Setu - Appointments & Calendar Management
        Route::get('/appointments', [AppointmentApiController::class, 'index']);
        Route::post('/appointments', [AppointmentApiController::class, 'store']);
        Route::get('/appointments/{id}', [AppointmentApiController::class, 'show']);
        Route::put('/appointments/{id}', [AppointmentApiController::class, 'update']);
        Route::post('/appointments/{id}/reschedule', [AppointmentApiController::class, 'reschedule']);
        Route::post('/appointments/{id}/cancel', [AppointmentApiController::class, 'cancel']);
        Route::post('/appointments/{id}/accept', [AppointmentApiController::class, 'accept']);
        Route::post('/appointments/{id}/reject', [AppointmentApiController::class, 'reject']);
        Route::post('/appointments/{id}/complete', [AppointmentApiController::class, 'complete']);
        Route::post('/appointments/{id}/no-show', [AppointmentApiController::class, 'noShow']);
        Route::get('/calendar', [AppointmentApiController::class, 'calendar']);

        // 📦 Pandit Setu - Asynchronous Service Orders
        Route::get('/service-orders', [ProfessionalServiceOrderApiController::class, 'index']);
        Route::get('/service-orders/{id}', [ProfessionalServiceOrderApiController::class, 'show']);
        Route::post('/service-orders/{id}/start', [ProfessionalServiceOrderApiController::class, 'start']);
        Route::post('/service-orders/{id}/deliver', [ProfessionalServiceOrderApiController::class, 'deliver']);

        // ⏰ Pandit Setu - Practitioner Availability
        Route::get('/availability', [AvailabilityApiController::class, 'getWeekly']);
        Route::put('/availability', [AvailabilityApiController::class, 'updateWeekly']);
        Route::get('/availability/exceptions', [AvailabilityApiController::class, 'listExceptions']);
        Route::post('/availability/exceptions', [AvailabilityApiController::class, 'storeException']);
        Route::put('/availability/exceptions/{id}', [AvailabilityApiController::class, 'updateException']);
        Route::delete('/availability/exceptions/{id}', [AvailabilityApiController::class, 'destroyException']);

        // 🔮 Pandit Setu - Professional Astrology Engine & Jajman Kundli
        Route::get('/branding', [JajmanKundliReportApiController::class, 'getBranding']);
        Route::post('/branding', [JajmanKundliReportApiController::class, 'updateBranding']);
        Route::get('/reports/branding', [JajmanKundliReportApiController::class, 'getBranding']);
        Route::post('/reports/branding', [JajmanKundliReportApiController::class, 'updateBranding']);
        Route::post('/kundli/reports/new-person', [JajmanKundliReportApiController::class, 'generateForNewPerson']);
        Route::post('/jajmans/kundli/reports/new-person', [JajmanKundliReportApiController::class, 'generateForNewPerson']);
        Route::get('/jajmans/{id}/kundli', [AstrologyApiController::class, 'jajmanKundli']);
        Route::post('/jajmans/{id}/kundli/calculate', [AstrologyApiController::class, 'recalculateJajmanKundli']);
        Route::post('/jajmans/{id}/kundli/reports', [JajmanKundliReportApiController::class, 'generate']);
        Route::post('/jajmans/{id}/kundli/pdf', [JajmanKundliReportApiController::class, 'generate']);
        Route::post('/jajmans/{id}/panchang/reports', [JajmanKundliReportApiController::class, 'generatePanchang']);
        Route::post('/jajmans/{id}/panchang-report', [JajmanKundliReportApiController::class, 'generatePanchang']);
        Route::post('/jajmans/{id}/daily-insights/reports', [JajmanKundliReportApiController::class, 'generateDailyInsights']);
        Route::post('/jajmans/{id}/daily-insights-report', [JajmanKundliReportApiController::class, 'generateDailyInsights']);
        Route::get('/reports', [JajmanKundliReportApiController::class, 'unifiedReports']);
        Route::post('/reports/payment/order', [JajmanKundliReportApiController::class, 'createReportPaymentOrder']);
        Route::post('/reports/payment/verify', [JajmanKundliReportApiController::class, 'verifyReportPayment']);
        Route::delete('/reports/{id}', [JajmanKundliReportApiController::class, 'destroy']);
        Route::get('/jajmans/reports', [JajmanKundliReportApiController::class, 'unifiedReports']);
        Route::get('/jajmans/{id}/reports', [JajmanKundliReportApiController::class, 'index']);
        Route::get('/jajmans/{id}/kundli/reports', [JajmanKundliReportApiController::class, 'index']);
        Route::get('/jajmans/{id}/kundli/pdf', [JajmanKundliReportApiController::class, 'index']);
        Route::get('/jajmans/{id}/kundli/reports/{reportId}', [JajmanKundliReportApiController::class, 'show']);
        Route::get('/jajmans/{id}/kundli/reports/{reportId}/download', [JajmanKundliReportApiController::class, 'download']);
        Route::get('/jajmans/{id}/kundli/pdf/{reportId}', [JajmanKundliReportApiController::class, 'download']);
        Route::post('/astrology/kundli/calculate', [AstrologyApiController::class, 'calculateKundli']);
        Route::get('/astrology/panchang/daily', [AstrologyApiController::class, 'dailyPanchang']);
        Route::get('/astrology/cities', [AstrologyApiController::class, 'cities']);
        Route::get('/calculations/{jobId}', [CalculationStatusController::class, 'show']);

        // 💼 Pandit Setu - Professional Services & Pricing Catalogue
        Route::get('/services', [ProfessionalServiceApiController::class, 'index']);
        Route::post('/services', [ProfessionalServiceApiController::class, 'store']);
        Route::get('/services/templates', [ProfessionalServiceApiController::class, 'templates']);
        Route::get('/services/summary', [ProfessionalServiceApiController::class, 'summary']);
        Route::get('/services/{id}', [ProfessionalServiceApiController::class, 'show']);
        Route::put('/services/{id}', [ProfessionalServiceApiController::class, 'update']);
        Route::post('/services/{id}/toggle-active', [ProfessionalServiceApiController::class, 'toggleActive']);
        Route::delete('/services/{id}', [ProfessionalServiceApiController::class, 'destroy']);

        // 🪔 Pandit Setu - Astrologer Pooja Management
        Route::get('/poojas', [\App\Http\Controllers\Api\AstrologerPoojaApiController::class, 'index']);
        Route::post('/poojas', [\App\Http\Controllers\Api\AstrologerPoojaApiController::class, 'store']);
        Route::get('/poojas/{id}', [\App\Http\Controllers\Api\AstrologerPoojaApiController::class, 'show']);
        Route::match(['put', 'post'], '/poojas/{id}', [\App\Http\Controllers\Api\AstrologerPoojaApiController::class, 'update']);
        Route::post('/poojas/{id}/toggle-active', [\App\Http\Controllers\Api\AstrologerPoojaApiController::class, 'toggleActive']);
        Route::post('/poojas/{id}/image', [\App\Http\Controllers\Api\AstrologerPoojaApiController::class, 'uploadImage']);
        Route::delete('/poojas/{id}/image', [\App\Http\Controllers\Api\AstrologerPoojaApiController::class, 'removeImage']);
        Route::delete('/poojas/{id}', [\App\Http\Controllers\Api\AstrologerPoojaApiController::class, 'destroy']);

        // 💰 Pandit Setu - Professional Payments, Transactions & Earnings
        Route::get('/payments', [ProfessionalPaymentApiController::class, 'index']);
        Route::post('/payments', [ProfessionalPaymentApiController::class, 'store']);
        Route::get('/payments/summary', [ProfessionalPaymentApiController::class, 'summary']);
        Route::get('/payments/chat-earnings', [ProfessionalPaymentApiController::class, 'chatEarnings']);
        Route::get('/payments/{id}', [ProfessionalPaymentApiController::class, 'show']);
        Route::post('/payments/{id}/refund', [ProfessionalPaymentApiController::class, 'refund']);
        Route::get('/jajmans/{id}/financial-summary', [ProfessionalPaymentApiController::class, 'jajmanFinancialSummary']);
        Route::get('/payments/jajmans/{id}', [ProfessionalPaymentApiController::class, 'jajmanFinancialSummary']);
        Route::get('/appointments/{id}/financial-summary', [ProfessionalPaymentApiController::class, 'appointmentFinancialSummary']);
        Route::get('/consultations/{id}/financial-summary', [ProfessionalPaymentApiController::class, 'consultationFinancialSummary']);

        // 🧾 Pandit Setu - Professional Invoices, Receipts & Financial Documents
        Route::get('/document-settings', [ProfessionalInvoiceApiController::class, 'getDocumentSettings']);
        Route::post('/document-settings', [ProfessionalInvoiceApiController::class, 'updateDocumentSettings']);
        Route::get('/invoices', [ProfessionalInvoiceApiController::class, 'index']);
        Route::post('/invoices', [ProfessionalInvoiceApiController::class, 'store']);
        Route::get('/invoices/summary', [ProfessionalInvoiceApiController::class, 'summary']);
        Route::get('/invoices/{id}', [ProfessionalInvoiceApiController::class, 'show']);
        Route::put('/invoices/{id}', [ProfessionalInvoiceApiController::class, 'update']);
        Route::post('/invoices/{id}/issue', [ProfessionalInvoiceApiController::class, 'issue']);
        Route::post('/invoices/{id}/cancel', [ProfessionalInvoiceApiController::class, 'cancel']);
        Route::post('/invoices/{id}/payments', [ProfessionalInvoiceApiController::class, 'recordPayment']);
        Route::get('/invoices/{id}/pdf', [ProfessionalInvoiceApiController::class, 'downloadInvoicePdf']);
        Route::get('/jajmans/{id}/invoices', [ProfessionalInvoiceApiController::class, 'jajmanInvoices']);
        Route::get('/receipts', [ProfessionalInvoiceApiController::class, 'receipts']);
        Route::get('/receipts/{id}', [ProfessionalInvoiceApiController::class, 'receiptShow']);
        Route::get('/receipts/{id}/pdf', [ProfessionalInvoiceApiController::class, 'downloadReceiptPdf']);

        // 🌐 Pandit Setu - Professional Public Profile & Booking Requests
        Route::get('/public-profile', [ProfessionalPublicProfileApiController::class, 'getProfile']);
        Route::post('/public-profile', [ProfessionalPublicProfileApiController::class, 'updateProfile']);
        Route::post('/public-profile/publish', [ProfessionalPublicProfileApiController::class, 'togglePublish']);
        Route::get('/booking-requests', [ProfessionalPublicProfileApiController::class, 'listBookingRequests']);
        Route::get('/booking-requests/{id}', [ProfessionalPublicProfileApiController::class, 'getBookingRequest']);
        Route::post('/booking-requests/{id}/accept', [ProfessionalPublicProfileApiController::class, 'acceptBookingRequest']);
        Route::post('/booking-requests/{id}/reject', [ProfessionalPublicProfileApiController::class, 'rejectBookingRequest']);
        Route::post('/booking-requests/{id}/propose-alternative', [ProfessionalPublicProfileApiController::class, 'proposeAlternative']);
        Route::post('/services/{id}/public-visibility', [ProfessionalPublicProfileApiController::class, 'updateServiceVisibility']);

        // 🌟 Pandit Setu - Astro Setu Listing Application
        Route::get('/app-listing', [\App\Http\Controllers\Api\AstroSetuListingApiController::class, 'getStatus']);
        Route::post('/app-listing', [\App\Http\Controllers\Api\AstroSetuListingApiController::class, 'submitApplication']);
        Route::put('/app-listing', [\App\Http\Controllers\Api\AstroSetuListingApiController::class, 'updatePendingApplication']);
        Route::match(['put', 'post'], '/app-listing/update', [\App\Http\Controllers\Api\AstroSetuListingApiController::class, 'updatePendingApplication']);
    });
});

/*
|--------------------------------------------------------------------------
| Pandit Setu - Public Profiles, Public Services & Client Booking APIs
|--------------------------------------------------------------------------
*/
Route::prefix('public')->middleware('throttle:60,1')->group(function () {
    Route::get('/practitioners/{slug}', [PublicBookingApiController::class, 'getProfile']);
    Route::get('/practitioners/{slug}/services', [PublicBookingApiController::class, 'getServices']);
    Route::get('/practitioners/{slug}/availability', [PublicBookingApiController::class, 'getAvailability']);
    Route::post('/practitioners/{slug}/booking-requests', [PublicBookingApiController::class, 'submitBookingRequest']);
    Route::get('/booking-requests/{reference}', [PublicBookingApiController::class, 'getBookingStatus']);
    Route::post('/booking-requests/{reference}/cancel', [PublicBookingApiController::class, 'clientCancel']);
});

Route::post('{lang?}/login', [AuthController::class, "login"]);
Route::post('{lang?}/register', [AuthController::class, "register"]);
Route::post('{lang?}/auth/verify-email-otp', [AuthController::class, 'verifyEmailOtp']);
Route::post('{lang?}/auth/resend-email-otp', [AuthController::class, 'resendEmailOtp'])->middleware('throttle:5,1');
Route::post('{lang?}/auth/google', [AuthController::class, 'loginWithGoogle']);
Route::get('/auth/google/redirect', [AuthController::class, 'redirectToGoogle']);
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback']);
Route::get('/fcm-token', [NotificationController::class, 'getAccessToken']);
Route::post('send-to-astrologer', [NotificationController::class, 'sendToAstrologer']);


// Non-localized direct chat routes
Route::group(['middleware' => ['auth:sanctum']], function () {
    Route::post('/chat/start-session', [ChatController::class, 'startSession']);
    Route::post('/chat/end-session', [ChatController::class, 'endChatSession']);
    Route::post('/chat/ably-token', [ChatApiController::class, 'createAblyToken']);
    Route::post('/chat/message/send', [ChatApiController::class, 'sendMessage']);
    Route::get('/chat/sessions/{sessionId}/messages', [ChatApiController::class, 'getMessages']);
    Route::get('/chat/sessions/{sessionId}/pricing', [ChatApiController::class, 'getSessionPricing']);
    Route::get('/chat/astrologers/{astrologerId}/pricing', [ChatApiController::class, 'getChatPricing']);
    Route::get('/chat/pricing/{astrologerId}', [ChatApiController::class, 'getChatPricing']);
    Route::post('/chat/session/end', [ChatApiController::class, 'endSession']);

    // 🔐 Customer Personal Data Sharing Consent
    Route::get('/customer/consent/{adminId}', [\App\Http\Controllers\Api\CustomerConsentApiController::class, 'getConsent']);
    Route::post('/customer/consent', [\App\Http\Controllers\Api\CustomerConsentApiController::class, 'recordConsent']);
    Route::get('/customer/consents', [\App\Http\Controllers\Api\CustomerConsentApiController::class, 'listConsents']);
    Route::post('/customer/consent/withdraw', [\App\Http\Controllers\Api\CustomerConsentApiController::class, 'withdrawConsent']);
    Route::post('/chat/deduct-fee', [ChatController::class, 'deductFee']);

    // 🔐 Customer Personal Data Sharing Consent
    Route::get('/customer/consent/{adminId}', [\App\Http\Controllers\Api\CustomerConsentApiController::class, 'getConsent']);
    Route::post('/customer/consent', [\App\Http\Controllers\Api\CustomerConsentApiController::class, 'recordConsent']);
    Route::get('/customer/consents', [\App\Http\Controllers\Api\CustomerConsentApiController::class, 'listConsents']);
    Route::post('/customer/consent/withdraw', [\App\Http\Controllers\Api\CustomerConsentApiController::class, 'withdrawConsent']);

    // 🛍️ Service Monetization Consumer Endpoints
    Route::post('/services/{id}/book-appointment', [ConsumerServiceApiController::class, 'bookAppointment']);
    Route::post('/services/{id}/order-deliverable', [ConsumerServiceApiController::class, 'orderDeliverable']);
    Route::get('/user/service-orders', [ConsumerServiceApiController::class, 'getUserServiceOrders']);
    Route::get('/user/service-orders/{id}', [ConsumerServiceApiController::class, 'getUserServiceOrder']);
    Route::post('/user/service-orders/{id}/confirm-completed', [ConsumerServiceApiController::class, 'confirmDeliverableCompletion']);
    Route::post('/user/service-orders/{id}/dispute', [ConsumerServiceApiController::class, 'disputeOrder']);
    Route::get('/user/appointments', [ConsumerServiceApiController::class, 'getUserAppointments']);
    Route::post('/user/appointments/{id}/cancel', [ConsumerServiceApiController::class, 'cancelUserAppointment']);
    Route::post('/user/appointments/{id}/report-no-show', [ConsumerServiceApiController::class, 'reportAppointmentNoShow']);

    // 📎 Private & Secure Service Order Attachments
    Route::post('/service-orders/{id}/attachments', [ServiceOrderAttachmentController::class, 'upload']);
    Route::get('/service-orders/{id}/attachments/{filename}', [ServiceOrderAttachmentController::class, 'download']);

    // ⚖️ Service Monetization Administrative Dispute & Exception Resolution
    Route::prefix('admin/monetization')->group(function () {
        Route::get('/review-queue', [\App\Http\Controllers\Admin\ServiceMonetizationAdminController::class, 'reviewQueue']);
        Route::post('/orders/{id}/resolve-dispute', [\App\Http\Controllers\Admin\ServiceMonetizationAdminController::class, 'resolveDispute']);
        Route::post('/appointments/{id}/resolve-cancellation', [\App\Http\Controllers\Admin\ServiceMonetizationAdminController::class, 'resolveCancellation']);
        Route::post('/appointments/{id}/resolve-no-show', [\App\Http\Controllers\Admin\ServiceMonetizationAdminController::class, 'resolveNoShow']);
    });
});

Route::group(['middleware' => ['auth:sanctum'], 'prefix' => "/{lang?}"], function () {
    Route::post('/razorpay/create-donation-order', [PaymentController::class, 'createDonationOrder']);
    Route::post('/razorpay/add-wallet-money', [PaymentController::class, 'addWalletMoney']);
    Route::post('/razorpay/create-pooja-order', [PaymentController::class, 'createPoojaOrder']);
    Route::post('/razorpay/create-premium-order', [PaymentController::class, 'createPremiumUser']);
    Route::post('/razorpay/verify', [PaymentController::class, 'verifySignature']);
    Route::post('/razorpay/payment/save-wallet', [PaymentController::class, 'saveWallet']);
    Route::post('/razorpay/payment/mark-cancelled', [PaymentController::class, 'markPaymentCancelled']);
    Route::post('/razorpay/payment/mark-failed', [PaymentController::class, 'markPaymentFailed']);

    Route::post('/chat/start-session', [ChatController::class, 'startSession']);
    Route::post('/chat/end-session', [ChatController::class, 'endChatSession']);
    Route::post('/chat/ably-token', [ChatApiController::class, 'createAblyToken']);
    Route::post('/chat/message/send', [ChatApiController::class, 'sendMessage']);
    Route::get('/chat/sessions/{sessionId}/messages', [ChatApiController::class, 'getMessages']);
    Route::get('/chat/sessions/{sessionId}/pricing', [ChatApiController::class, 'getSessionPricing']);
    Route::get('/chat/astrologers/{astrologerId}/pricing', [ChatApiController::class, 'getChatPricing']);
    Route::get('/chat/pricing/{astrologerId}', [ChatApiController::class, 'getChatPricing']);
    Route::post('/chat/session/end', [ChatApiController::class, 'endSession']);

    // 🔐 Customer Personal Data Sharing Consent
    Route::get('/customer/consent/{adminId}', [\App\Http\Controllers\Api\CustomerConsentApiController::class, 'getConsent']);
    Route::post('/customer/consent', [\App\Http\Controllers\Api\CustomerConsentApiController::class, 'recordConsent']);
    Route::get('/customer/consents', [\App\Http\Controllers\Api\CustomerConsentApiController::class, 'listConsents']);
    Route::post('/customer/consent/withdraw', [\App\Http\Controllers\Api\CustomerConsentApiController::class, 'withdrawConsent']);

    // 🛍️ Service Monetization Consumer Endpoints
    Route::post('/services/{id}/book-appointment', [ConsumerServiceApiController::class, 'bookAppointment']);
    Route::post('/services/{id}/order-deliverable', [ConsumerServiceApiController::class, 'orderDeliverable']);
    Route::get('/user/service-orders', [ConsumerServiceApiController::class, 'getUserServiceOrders']);
    Route::get('/user/service-orders/{id}', [ConsumerServiceApiController::class, 'getUserServiceOrder']);
    Route::post('/user/service-orders/{id}/confirm-completed', [ConsumerServiceApiController::class, 'confirmDeliverableCompletion']);
    Route::post('/user/service-orders/{id}/dispute', [ConsumerServiceApiController::class, 'disputeOrder']);
    Route::get('/user/appointments', [ConsumerServiceApiController::class, 'getUserAppointments']);
    Route::post('/user/appointments/{id}/cancel', [ConsumerServiceApiController::class, 'cancelUserAppointment']);
    Route::post('/user/appointments/{id}/report-no-show', [ConsumerServiceApiController::class, 'reportAppointmentNoShow']);

    // 📎 Private & Secure Service Order Attachments
    Route::post('/service-orders/{id}/attachments', [ServiceOrderAttachmentController::class, 'upload']);
    Route::get('/service-orders/{id}/attachments/{filename}', [ServiceOrderAttachmentController::class, 'download']);

    // ⚖️ Service Monetization Administrative Dispute & Exception Resolution
    Route::prefix('admin/monetization')->group(function () {
        Route::get('/review-queue', [\App\Http\Controllers\Admin\ServiceMonetizationAdminController::class, 'reviewQueue']);
        Route::post('/orders/{id}/resolve-dispute', [\App\Http\Controllers\Admin\ServiceMonetizationAdminController::class, 'resolveDispute']);
        Route::post('/appointments/{id}/resolve-cancellation', [\App\Http\Controllers\Admin\ServiceMonetizationAdminController::class, 'resolveCancellation']);
        Route::post('/appointments/{id}/resolve-no-show', [\App\Http\Controllers\Admin\ServiceMonetizationAdminController::class, 'resolveNoShow']);
    });

    Route::post('/update-user-fcm-token', [UserController::class, 'updateFcmToken']);


    Route::post('/firebase-chat/store', [FirebaseChatController::class, 'store']);
    Route::post('/chat/deduct-fee', [ChatController::class, 'deductFee']);

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/update-profile', [UserController::class, 'updateProfile']);
    Route::get('/user-details', [UserController::class, 'userProfile']);
    Route::post('/wallet/pay-for-premium', [PaymentController::class, 'payForPremium']);
    Route::get('/auth/check', function (Request $request) {
        $user = $request->user();

        // Check if user is premium and the subscription is over 30 days old
        if ($user->role === 'premium' && $user->updated_at->diffInDays(Carbon::now()) > 30) {
            $user->role = 'free';
            $user->save();
        }
        return response()->json(['success' => true, 'user' => $user]);
    });
});

/*
|--------------------------------------------------------------------------
| Mini-Phase 2: Astrology Profile & Geocoding API Routes (v1)
|--------------------------------------------------------------------------
*/
Route::prefix('v1')->group(function () {
    Route::get('/geo/cities', [GeoController::class, 'cities']);
    Route::get('/panchang/daily', [DailyPanchangController::class, 'daily']);
    Route::get('/calculations/{jobId}', [CalculationStatusController::class, 'show']);
    Route::get('/horoscope/daily', [DailyHoroscopeApiController::class, 'daily']);
    Route::get('/horoscope/daily/{sign}', [DailyHoroscopeApiController::class, 'show']);
    Route::get('/horoscope', [DailyHoroscopeApiController::class, 'daily']);
    Route::get('/horoscope/{period}', [DailyHoroscopeApiController::class, 'daily'])->where('period', 'daily|weekly|monthly|yearly');
    Route::get('/horoscope/{period}/{sign}', [DailyHoroscopeApiController::class, 'show'])->where('period', 'daily|weekly|monthly|yearly');

    Route::middleware('auth:sanctum')->group(function () {
        Route::match(['post', 'put'], '/astrology/profiles/primary', [AstrologyProfileController::class, 'savePrimary']);
        Route::apiResource('/astrology/profiles', AstrologyProfileController::class);
        Route::get('/astrology/personalized-insights/today', [PersonalizedInsightsApiController::class, 'today']);
        Route::post('/astrology/personalized-insights/calculate', [PersonalizedInsightsApiController::class, 'calculate']);
        Route::post('/kundli/generate', [KundliApiController::class, 'generate']);
        Route::get('/astrology/kundli', [KundliApiController::class, 'show']);
        Route::post('/astrology/kundli/calculate', [KundliApiController::class, 'calculate']);

        // M6: Kundli Details, Dashas, Saved Reports, and PDF Export
        Route::get('/kundli/{profileId}/dashas', [KundliApiController::class, 'dashas']);
        Route::get('/astrology/kundli/{profileId}/dashas', [KundliApiController::class, 'dashas']);
        Route::get('/kundli/saved', [KundliApiController::class, 'listSaved']);
        Route::get('/kundli/saved/{id}', [KundliApiController::class, 'showSaved']);
        Route::post('/kundli/save', [KundliApiController::class, 'saveSnapshot']);
        Route::delete('/kundli/saved/{id}', [KundliApiController::class, 'deleteSaved']);
        Route::get('/kundli/pdf', [KundliApiController::class, 'downloadPdf']);
        Route::get('/astrology/kundli/pdf', [KundliApiController::class, 'downloadPdf']);

        // M8: Daily Notifications & Device Token Management
        Route::post('/notifications/devices/register', [\App\Http\Controllers\Api\NotificationSettingsApiController::class, 'registerDevice']);
        Route::post('/notifications/devices/remove', [\App\Http\Controllers\Api\NotificationSettingsApiController::class, 'removeDevice']);
        Route::get('/notifications/preferences', [\App\Http\Controllers\Api\NotificationSettingsApiController::class, 'getPreferences']);
        Route::put('/notifications/preferences', [\App\Http\Controllers\Api\NotificationSettingsApiController::class, 'updatePreferences']);

        // M9.2 Work Package A4: Detailed Kundli Report Commerce, Lifecycle & Delivery
        Route::post('/kundli/reports/purchase', [KundliReportDeliveryController::class, 'purchase']);
        Route::get('/kundli/reports/{reportUuid}/status', [KundliReportDeliveryController::class, 'status']);
        Route::get('/kundli/reports/{reportUuid}/download-url', [KundliReportDeliveryController::class, 'downloadUrl']);
    });

    // M9.2 Work Package A4: Temporary Signed Download Route (signature-validated)
    Route::get('/kundli/reports/download/{reportUuid}', [KundliReportDeliveryController::class, 'download'])
        ->name('kundli.reports.download');
});
