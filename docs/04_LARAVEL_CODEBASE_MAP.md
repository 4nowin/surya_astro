# Astro Setu Backend — Codebase Map

Use this map as the primary navigation index when modifying or debugging backend functionality.

## 1. Entry Points, Routing & Middleware

| Area | File Path | Responsibility |
|---|---|---|
| HTTP / Console Bootstrap | `bootstrap/app.php` | Binds HTTP Kernel, Console Kernel, Exception Handler |
| HTTP Kernel & Middleware | `app/Http/Kernel.php` | Web/API middleware stacks and route aliases (`role`, `auth.admin`, `super_admin`) |
| API Routes | `routes/api.php` | All `/api/*`, `/api/v1/*`, `/api/astrologer/*`, `/api/public/*` endpoints |
| Web & Admin Routes | `routes/web.php` | Blade web pages, Razorpay web/webhooks, `/admin/*` panel, `/p/{slug}` |
| Console Scheduler | `app/Console/Kernel.php` | Schedules `astro:calculate-worker` (1m) & `monetization:expire-appointments` (5m) |
| Custom Middleware | `app/Http/Middleware/EnsureAdminAuthenticated.php`, `EnsureSuperAdmin.php`, `LanguageMiddleware.php` | Admin guard enforcement, Super Admin RBAC, session locale |
| Calc Microservice Entry | `astro-calc-service/server.php` | Stateless PHP 8.4 CLI HTTP daemon on `:8080` with FFI |

## 2. Controllers (`app/Http/Controllers/Api/`)

| Domain | File Path | Key Methods |
|---|---|---|
| Consumer Auth & Profile | `AuthController.php`, `UserController.php` | `login`, `register`, `loginWithGoogle`, `logout`; `userProfile`, `updateProfile`, `updateFcmToken` |
| Astrologer Auth & Listing | `AdminAuthController.php`, `AstroSetuListingApiController.php` | `login`, `register`, `me`, `logout`; `getStatus`, `submitApplication`, `updatePendingApplication` |
| Astrologers & Reviews | `AstrologerController.php`, `ReviewController.php` | `index`, `getBookedPoojas`, `getDonations`; `store`, `index` |
| Chat (Ably + MySQL) | `ChatApiController.php`, `ChatController.php`, `AstrologerChatController.php`, `FirebaseChatController.php` | `createAblyToken`, `sendMessage`, `getMessages`, `endSession`; `startSession`; legacy `store` |
| Jajman CRM & Consent | `JajmanApiController.php`, `CustomerConsentApiController.php`, `ConsultationApiController.php` | `index`, `store`, `merge`, `birthDetails`, `family`, `notes`; `recordConsent`; `getConversations` |
| Services & Appointments | `ConsumerServiceApiController.php`, `ProfessionalServiceApiController.php`, `AppointmentApiController.php`, `AvailabilityApiController.php`, `ProfessionalServiceOrderApiController.php`, `ServiceOrderAttachmentController.php` | Discovery, booking, 12h cancel, dispute, practitioner CRUD, calendar, availability, deliverables |
| Public Booking | `PublicBookingApiController.php`, `ProfessionalPublicProfileApiController.php` | Public slug profile, availability, booking request, accept/reject/propose-alternative |
| Payments & Invoices | `PaymentController.php`, `ProfessionalPaymentApiController.php`, `ProfessionalInvoiceApiController.php` | Razorpay orders/verify, wallet pay; practitioner ledger, refunds, chat earnings, invoices, PDFs |
| Astrology & Reports | `KundliApiController.php`, `DailyPanchangController.php`, `DailyHoroscopeApiController.php`, `PersonalizedInsightsApiController.php`, `AstrologyProfileController.php`, `GeoController.php`, `CalculationStatusController.php`, `KundliReportDeliveryController.php`, `AstrologyApiController.php`, `JajmanKundliReportApiController.php` | Kundli, Panchang, Horoscope, Insights, Profiles, Cities, Job polling, Paid/Jajman PDF reports & branding |
| Notifications | `NotificationSettingsApiController.php`, `NotificationController.php`, `SendNotificationController.php` | `registerDevice`, `removeDevice`, `getPreferences`, `updatePreferences`, `sendToAstrologer` |
| Poojas | `PoojaController.php`, `AstrologerPoojaApiController.php` | Consumer pooja listing; practitioner pooja CRUD & image upload |
| Admin Monetization | `app/Http/Controllers/Api/Admin/ServiceMonetizationAdminController.php` | `reviewQueue`, `resolveDispute`, `resolveCancellation`, `resolveNoShow` |

## 3. Services & Core Packages

| Feature | File / Directory Path | Responsibility |
|---|---|---|
| Ably Auth & Broadcast | `app/Services/Chat/AblyAuthService.php`, `ChatBroadcaster.php` | Mints scoped `TokenRequest`; publishes to `chat:session:{id}` with outbox fallback |
| Pricing & Markup | `app/Services/Pricing/PricingService.php` | 20% platform markup (`PLATFORM_MARKUP_PERCENT = 20`) in integer paise |
| Service Monetization | `app/Services/Services/ServiceOrderService.php`, `AppointmentConflictService.php` | Atomic escrow booking/delivery, slot conflicts, cancellations, refunds |
| Jajman Auto-Link & Merge | `app/Services/Jajman/JajmanAutoLinkService.php`, `JajmanMergeService.php` | Phone/email auto-linking, duplicate flagging, record merging |
| Notifications (FCM) | `app/Services/Notifications/FirebaseNotificationService.php`, `ChatNotificationService.php`, `app/Services/FcmService.php` | FCM HTTP v1 OAuth2 dispatch, chat push notifications |
| Astrology Engine Drivers | `app/Services/Astrology/CalculationJobManager.php`, `CalculationDispatcher.php`, `LocalCalculationDriver.php`, `RemoteHttpCalculationDriver.php`, `NativeEphemerisResolver.php` | Job deduplication, lease locking, local FFI vs HMAC-signed remote HTTP driver |
| Astrology Domain & PDFs | `app/Services/Astrology/KundliService.php`, `DashaService.php`, `DailyPanchangService.php`, `PersonalizedAstrologyService.php`, `YogaDoshaOrchestrator.php`, `ReportPurchaseService.php`, `Pdf/KundliPdfService.php`, `Pdf/PremiumKundliPdfService.php`, `Pdf/SvgVargaRenderer.php` | Chart math, dashas, panchang, ₹149 report commerce, bilingual Dompdf/mPDF rendering |
| Ephemeris & Panchang Core | `packages/astrology/jpl-moshier-ephemeris-php/src/`, `packages/astrology/panchang-core/src/` | Moshier FFI wrapper (True Citra Lahiri), Tithi/Nakshatra/Muhurta calculations |

## 4. Key Models (`app/Models/`)

- **Auth & Actors:** `User.php`, `Admin.php`, `Astrologer.php`, `AstrologerApplication.php`
- **CRM & Consent:** `Jajman.php`, `JajmanBirthDetail.php`, `JajmanFamilyRelationship.php`, `JajmanNote.php`, `JajmanMergeLog.php`, `JajmanKundliReport.php`, `CustomerAstrologerConsent.php`
- **Services & Bookings:** `ProfessionalService.php`, `ProfessionalAvailability.php`, `ProfessionalAvailabilityException.php`, `Appointment.php`, `ProfessionalServiceOrder.php`, `Consultation.php`, `ProfessionalPublicProfile.php`, `ProfessionalBookingRequest.php`
- **Chat & Money:** `ChatSession.php`, `Chat.php`, `UserAstrologerChatAllowance.php`, `UserWalletTransaction.php`, `ProfessionalTransaction.php`, `ProfessionalInvoice.php`, `ProfessionalInvoiceItem.php`, `ProfessionalDocumentSetting.php`, `Payment.php`
- **Astrology & Notifications:** `UserAstrologyProfile.php`, `AstrologyCalculationJob.php`, `DailyPanchangCache.php`, `DailyInsightRule.php`, `SavedKundli.php`, `ReportPurchase.php`, `KundliReport.php`, `UserDevice.php`, `UserNotificationPreference.php`, `NotificationDelivery.php`

## 5. Console Commands, Config & Tests

| Area | File Path | Responsibility |
|---|---|---|
| Console Commands | `app/Console/Commands/AstrologyCalculateWorkerCommand.php`, `ExpirePendingAppointmentsCommand.php`, `DispatchDailyNotificationsCommand.php`, `RetryFailedChatBroadcastsCommand.php`, `ProvisionDefaultChatServices.php`, `DiagnoseAstrologyEngine.php` | Cron workers (`astro:calculate-worker`, `monetization:expire-appointments`, `notifications:dispatch`, `chat:retry-broadcasts`) |
| Configuration | `config/astrology.php`, `config/panchang.php`, `config/services.php`, `config/sanctum.php`, `config/permission.php`, `config/geocoding.php` | Driver selection, FFI/ephemeris paths, Ably/FCM/Razorpay/Google keys |
| Migrations | `database/migrations/` (56 files) | Full MySQL schema |
| Tests | `tests/Unit/Astrology/` (8 files), `tests/Feature/` (~63 files) | Ephemeris benchmarks, chat migration, monetization E2E, Jajman CRM, PDF generation |

---

## Documentation Maintenance

Update this file (`docs/04_CODEBASE_MAP.md`) whenever files are added, renamed, or moved across controllers, services, models, packages, or console commands.
