# Astro Setu Backend — Features and Workflows

## 1. Consumer Authentication & Profile Management
- **Consuming App:** Astro Setu
- **Workflow:**
  1. Consumer submits credentials (`POST /api/{lang?}/login`), registration (`POST /api/{lang?}/register`), or Google ID token (`POST /api/{lang?}/auth/google`).
  2. `AuthController` (`app/Http/Controllers/Api/AuthController.php`) validates input, verifies password or Google `id_token` via `Google_Client`, creates/fetches `User`, credits `+10` wallet bonus to referrer if `referred_by` is present, and issues a Sanctum token (`createToken`).
  3. Consumer fetches/updates profile via `GET /api/{lang?}/user-details` and `POST /api/{lang?}/update-profile` (`UserController`).
  4. Birth profiles for astrology are managed via `AstrologyProfileController` (`/api/v1/astrology/profiles*`, `UserAstrologyProfile`).
- **Tables:** `users`, `personal_access_tokens`, `user_astrology_profiles`.
- **Failure Cases:** Invalid credentials (`401`), invalid Google token (`401`), validation errors (`422`).

## 2. Astrologer Onboarding & Marketplace Listing
- **Consuming App:** Pandit Setu + Web Admin
- **Workflow:**
  1. Practitioner registers via `POST /api/astrologer/astro-register` or logs in via `POST /api/astrologer/astro-login` (`AdminAuthController`). Registration assigns Spatie role `Astrologer` on guard `admin` and returns a Sanctum token.
  2. Practitioner submits listing application via `POST /api/astrologer/app-listing` (`AstroSetuListingApiController`) with profile image stored under `public/astro-setu/applications/`.
  3. Super Admin approves/rejects in Web Admin (`Admin\AstrologerApplicationController`), which creates/updates `Astrologer` (`astrologers`) and `ProfessionalPublicProfile` (`professional_public_profiles`).
- **Tables:** `admins`, `model_has_roles`, `astrologer_applications`, `astrologers`, `professional_public_profiles`.
- **Business Rules:** Protected `/api/astrologer/*` routes require `['auth:sanctum', 'role:Astrologer']`.

## 3. Jajman CRM, Auto-Linking, Merge & Consent
- **Consuming App:** Pandit Setu (Consent shared with Astro Setu)
- **Workflow:**
  1. Practitioners manage Jajmans, birth details, family relationships, and notes via `JajmanApiController` (`/api/astrologer/jajmans*`).
  2. When a consumer initiates chat or booking, `JajmanAutoLinkService` (`app/Services/Jajman/JajmanAutoLinkService.php`) normalizes phone/email (`ContactNormalization`) and links or creates a `Jajman` in `professional_jajmans`, flagging potential duplicates.
  3. Practitioners compare and merge duplicates via `GET /api/astrologer/jajmans/merge/compare` and `POST /api/astrologer/jajmans/merge` (`JajmanMergeService`, `jajman_merge_logs`).
  4. Consumer data-sharing consent is queried/granted/withdrawn via `CustomerConsentApiController` (`/api/{lang?}/customer/consent*`, `customer_astrologer_consents`).
- **Tables:** `jajmans`, `professional_jajmans`, `jajman_birth_details`, `jajman_family_relationships`, `jajman_notes`, `jajman_merge_logs`, `customer_astrologer_consents`.
- **Business Rules:** Generating Kundli/Daily Insights on a linked consumer without consent returns `403` with `status: 'consent_required'`.

## 4. Services, Appointments & Deliverable Orders
- **Consuming App:** Both (Pandit Setu creates/fulfills; Astro Setu discovers/books)
- **Workflow:**
  1. Practitioner defines services (`ProfessionalServiceApiController`, `/api/astrologer/services*`) and weekly availability/exceptions (`AvailabilityApiController`, `/api/astrologer/availability*`).
  2. Consumer discovers services (`GET /api/{lang?}/services*`, `GET /api/{lang?}/astrologers/{id}/availability`) via `ConsumerServiceApiController`.
  3. Consumer books an appointment (`POST /api/{lang?}/services/{id}/book-appointment`, `BookAppointmentRequest`) or orders a deliverable (`POST /api/{lang?}/services/{id}/order-deliverable`, `OrderDeliverableRequest`) with `client_nonce`.
  4. `ServiceOrderService` (`app/Services/Services/ServiceOrderService.php`) checks slot conflicts (`AppointmentConflictService`), applies 20% platform markup (`PricingService`), and atomically debits `users.wallet_balance` (`lockForUpdate()`) into escrow.
  5. Practitioner accepts/rejects/completes/reschedules (`AppointmentApiController`) or starts/delivers orders (`ProfessionalServiceOrderApiController`) with attachments (`ServiceOrderAttachmentController`).
  6. Consumer confirms completion or disputes (`ConsumerServiceApiController`); Super Admin resolves disputes/cancellations/no-shows (`Admin\ServiceMonetizationAdminController`).
- **Tables:** `professional_services`, `professional_availabilities`, `professional_availability_exceptions`, `appointments`, `professional_service_orders`, `user_wallet_transactions`.
- **Business Rules & Failure Cases:**
  - Insufficient wallet balance returns `402` with shortfall details.
  - Consumer appointment cancellation enforces a **12-hour cutoff**; unconfirmed appointments >24h old are auto-expired and refunded by `monetization:expire-appointments`.

## 5. Real-Time Chat & Per-Message Billing
- **Consuming App:** Both
- **Workflow:**
  1. Consumer starts a session via `POST /api/{lang?}/chat/start-session` (`ChatController@startSession`), which creates/resumes `ChatSession` and triggers `JajmanAutoLinkService`.
  2. Both apps fetch a scoped Ably `TokenRequest` via `POST /chat/ably-token` (`ChatApiController@createAblyToken`, `AblyAuthService`) and subscribe to Ably channel `chat:session:{sessionId}` (`message.created`).
  3. Messages are sent via `POST /chat/message/send` (`ChatApiController@sendMessage`) with `client_nonce` idempotency.
  4. `ChatApiController` checks `UserAstrologerChatAllowance` (free quota) or debits `users.wallet_balance` via `PricingService`, saves to `chats`, dispatches `ChatBroadcaster` (with `chat_broadcast_outbox` fallback), and triggers `ChatNotificationService`.
  5. Either party ends the session via `POST /chat/session/end`.
- **Tables:** `chat_sessions`, `chats`, `chat_broadcast_outbox`, `user_astrologer_chat_allowances`, `user_wallet_transactions`.
- **Failure Cases:** Insufficient balance returns `402`. Legacy `FirebaseChatController@store` remains only for backward compatibility.

## 6. Wallet, Razorpay Payments & Practitioner Invoicing
- **Consuming App:** Both
- **Workflow:**
  1. Consumer initiates Razorpay order (`add-wallet-money`, `create-pooja-order`, `create-donation-order`, `create-premium-order`) via `PaymentController`, verifies signature via `POST /razorpay/verify`, or completes via `RazorpayController` webhooks.
  2. `PaymentController@payForPremium` supports wallet-funded premium upgrade.
  3. Practitioners record offline/online payments, issue refunds (`ProfessionalPaymentApiController`), view chat earnings (`/api/astrologer/payments/chat-earnings`), configure document settings, and issue GST/non-GST invoices & PDF receipts (`ProfessionalInvoiceApiController`).
- **Tables:** `payments`, `orders`, `order_details`, `user_wallet_transactions`, `professional_transactions`, `professional_invoices`, `professional_invoice_items`, `professional_document_settings`.

## 7. Astrology Calculations, Kundli Reports & Branding
- **Consuming App:** Both
- **Workflow:**
  1. Consumer calls `POST /api/v1/kundli/generate`, `GET /api/v1/panchang/daily`, `GET /api/v1/horoscope/{period}`, or `GET /api/v1/astrology/personalized-insights/today`.
  2. `CalculationJobManager` checks `astrology_calculation_jobs` by `canonical_key`. On cache hit, returns `200`; on miss, dispatches via `RemoteHttpCalculationDriver` (`astro-calc-service`) or queues `202 Accepted` for `astro:calculate-worker` (polled via `GET /api/v1/calculations/{jobId}`).
  3. Paid consumer ₹149 Kundli reports use `ReportPurchaseService` (`POST /api/v1/kundli/reports/purchase`) with `idempotency_key` wallet debit, compensating refund on failure, and signed URL download (`KundliReportDeliveryController`).
  4. Practitioners generate Jajman Kundli/Panchang/Daily Insights reports (`JajmanKundliReportApiController`, `AstrologyApiController`), including atomic new-person Kundli + Jajman creation (`POST /api/astrologer/kundli/reports/new-person`), with `free` vs `detailed` tier and custom `PractitionerBranding` (`/api/astrologer/branding`).
- **Tables:** `astrology_calculation_jobs`, `daily_panchang_cache`, `daily_insight_rules`, `saved_kundlis`, `report_purchases`, `kundli_reports`, `jajman_kundli_reports`.

## 8. Notifications & Daily Briefings
- **Consuming App:** Astro Setu (Backend endpoint exists for Pandit Setu)
- **Workflow:**
  1. Consumer registers device via `POST /api/v1/notifications/devices/register` and manages preferences via `GET|PUT /api/v1/notifications/preferences` (`NotificationSettingsApiController`).
  2. `notifications:dispatch` (`DispatchDailyNotificationsCommand`) acquires `Cache::lock`, queries `user_notification_preferences` and `user_devices`, and dispatches via `FirebaseNotificationService` (FCM HTTP v1), recording idempotency in `notification_deliveries`.
  3. Admin/legacy triggers use `SendNotificationController` and `NotificationController`.
- **Tables:** `user_devices`, `user_notification_preferences`, `notification_deliveries`.

---

## Documentation Maintenance

Update this file (`docs/03_FEATURES_AND_WORKFLOWS.md`) whenever a feature workflow, controller action, validation rule, or business rule changes.
