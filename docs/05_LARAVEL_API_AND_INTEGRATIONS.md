# Astro Setu Backend — API and Integrations

## 1. Base Configuration & Conventions

- **Base API Prefix:** `/api` (with optional `/{lang}` where `lang` is `en` or `hi` on consumer routes).
- **Versioning:** Core consumer/practitioner routes live at `/api/*` and `/api/astrologer/*`; standardized astrology & notification endpoints live at `/api/v1/*`; unauthenticated practitioner booking lives at `/api/public/*`.
- **Authentication:** `Authorization: Bearer <sanctum_token>` (`auth:sanctum`).
  - Consumer tokens belong to `App\Models\User`.
  - Practitioner tokens belong to `App\Models\Admin` and require Spatie role `Astrologer` on `/api/astrologer/*`.
- **Error Conventions:** Standard Laravel JSON errors (`401` unauthenticated, `403` forbidden / `consent_required`, `402` insufficient wallet balance with shortfall, `422` FormRequest validation `errors` map).

---

## 2. Key API Endpoints by Consuming Application

### A. Astro Setu (Consumer App) Endpoints

| HTTP & Route | Controller@Action | Auth | Purpose |
|---|---|---|---|
| `POST /{lang?}/login`, `register`, `auth/verify-email-otp`, `auth/resend-email-otp`, `auth/google` | `AuthController@login`, `register`, `verifyEmailOtp`, `resendEmailOtp`, `loginWithGoogle` | Public | Consumer login, signup (6-digit Email OTP verification, +10 referral on verify), Google OAuth |
| `GET /{lang?}/auth/check`, `user-details` | Closure / `UserController@userProfile` | Sanctum | Session validation & user profile |
| `POST /{lang?}/update-profile`, `logout` | `UserController@updateProfile`, `AuthController@logout` | Sanctum | Profile update & token revocation |
| `GET /{lang?}/astrologers`, `poojas`, `home-poojas` | `AstrologerController@index`, `PoojaController@index`, `homePoojas` | Public | Astrologer & pooja discovery |
| `GET /{lang?}/services*`, `astrologers/{id}/availability` | `ConsumerServiceApiController@*` | Public | Service catalog & slot availability |
| `POST /{lang?}/services/{id}/book-appointment`, `order-deliverable` | `ConsumerServiceApiController@bookAppointment`, `orderDeliverable` | Sanctum | Atomic wallet-escrowed booking/order |
| `GET|POST /{lang?}/user/service-orders*`, `user/appointments*` | `ConsumerServiceApiController@*` | Sanctum | Order confirmation, disputes, 12h cancel, no-show |
| `POST /{lang?}/razorpay/*`, `wallet/pay-for-premium` | `PaymentController@*` | Sanctum | Wallet top-up, pooja/donation/premium orders & verify |
| `POST /{lang?}/chat/start-session` | `ChatController@startSession` | Sanctum | Start/resume chat session & auto-link Jajman |
| `GET|POST /v1/astrology/profiles*` | `AstrologyProfileController@*` | Sanctum | Consumer birth profiles |
| `POST /v1/kundli/generate`, `GET /v1/kundli/saved*` | `KundliApiController@*` | Sanctum | Kundli calculation (200/202) & saved snapshots |
| `GET /v1/panchang/daily`, `GET /v1/horoscope/{period?}/{sign?}`, `GET /v1/geo/cities` | `DailyPanchangController`, `DailyHoroscopeApiController`, `GeoController` | Public | Daily Panchang, Horoscope, City search |
| `GET /v1/astrology/personalized-insights/today` | `PersonalizedInsightsApiController@today` | Sanctum | Personalized daily insights (200/202) |
| `GET /v1/calculations/{jobId}` | `CalculationStatusController@show` | Public | Poll async calculation job status |
| `POST /v1/notifications/devices/{register|remove}`, `GET|PUT /v1/notifications/preferences` | `NotificationSettingsApiController@*` | Sanctum | FCM device token registry & preferences |

### B. Pandit Setu (Astrologer SaaS App) Endpoints (`/api/astrologer/*`)

| HTTP & Route | Controller@Action | Auth | Purpose |
|---|---|---|---|
| `POST /astrologer/astro-login`, `astro-register`, `auth/verify-email-otp`, `auth/resend-email-otp`, `auth/google` | `AdminAuthController@login`, `register`, `verifyEmailOtp`, `resendEmailOtp`, `loginWithGoogle` | Public | Practitioner login, registration (6-digit Email OTP verification), and Google OAuth |
| `GET /astrologer/me`, `POST /astrologer/logout` | `AdminAuthController@me`, `logout` | Sanctum + Role | Current practitioner profile & logout |
| `GET|POST|PUT|DELETE /astrologer/jajmans*`, `merge*` | `JajmanApiController@*` | Sanctum + Role | Jajman CRM, birth details, family, notes, merge |
| `GET /astrologer/conversations`, `GET|POST /astrologer/consultations` | `ConsultationApiController@*` | Sanctum + Role | Consultation history & logging |
| `GET|POST|PUT /astrologer/appointments*`, `calendar`, `availability*` | `AppointmentApiController@*`, `AvailabilityApiController@*` | Sanctum + Role | Appointments, accept/reject/complete/reschedule, schedule |
| `GET|POST /astrologer/services*`, `poojas*`, `service-orders*` | `ProfessionalServiceApiController`, `AstrologerPoojaApiController`, `ProfessionalServiceOrderApiController` | Sanctum + Role | Service/pooja catalog & deliverable fulfillment |
| `GET|POST /astrologer/payments*`, `payments/chat-earnings` | `ProfessionalPaymentApiController@*` | Sanctum + Role | Payment ledger, refunds, chat earnings |
| `GET|POST|PUT /astrologer/invoices*`, `document-settings`, `receipts*` | `ProfessionalInvoiceApiController@*` | Sanctum + Role | Invoicing, receipts & PDF downloads |
| `GET|POST /astrologer/branding`, `reports`, `jajmans/{id}/kundli*`, `kundli/reports/new-person` | `JajmanKundliReportApiController@*`, `AstrologyApiController@*` | Sanctum + Role | Freemium/branded reports, Kundli/Panchang/Insights |
| `GET|POST|PUT /astrologer/app-listing*`, `public-profile*`, `booking-requests*` | `AstroSetuListingApiController`, `ProfessionalPublicProfileApiController` | Sanctum + Role | Marketplace listing, public profile & booking requests |

### C. Shared Chat & Consent Endpoints

| HTTP & Route | Controller@Action | Consuming App(s) | Purpose |
|---|---|---|---|
| `POST /chat/ably-token` (also `/astrologer/chat/ably-token`) | `ChatApiController@createAblyToken` | Both | Mint scoped Ably `TokenRequest` for `chat:session:{id}` |
| `GET /chat/sessions/{sessionId}/messages` | `ChatApiController@getMessages` | Both | Paginated history (`limit`, `before_id`, `after_id`) |
| `POST /chat/message/send` | `ChatApiController@sendMessage` | Both | Idempotent (`client_nonce`) send, bill, persist & broadcast |
| `POST /chat/session/end` | `ChatApiController@endSession` | Both | End active chat session |
| `GET|POST /customer/consent*` | `CustomerConsentApiController@*` | Both | Check, grant, decline, or withdraw birth-data consent |

---

## 3. External Integrations

- **Ably (`ably/ably-php`):**
  - Channel: `chat:session:{sessionId}`, Event: `message.created`.
  - Auth: `AblyAuthService` signs `TokenRequest`s using `ABLY_KEY`. Failed server-side publishes queue into `chat_broadcast_outbox` and retry via `chat:retry-broadcasts`.
- **Firebase Cloud Messaging (`google/auth`, `kreait/firebase-php`):**
  - Uses FCM HTTP v1 API with service account credentials (`FIREBASE_PROJECT_ID`, `FIREBASE_CREDENTIALS_PATH`).
  - Note: Astro Setu actively registers devices at `/api/v1/notifications/devices/register`; Pandit Setu does not currently call `/api/astrologer/save-token`.
- **Remote Astrology Calculation Service (`astro-calc-service/server.php`):**
  - Internal HTTP daemon (`POST /calculate/planetary-positions`, `daily-panchang`, `kundli`, `kundli-complete`, `personalized-insights`), authenticated via HMAC-SHA256 (`ASTRO_CALCULATION_HMAC_SECRET`).
- **Razorpay (`razorpay/razorpay`):**
  - Order creation, client signature verification, and CSRF-exempt webhook (`/payment/razorpay/webhook`).

---

## 4. Environment Variables (Names Only)

- **Core & DB:** `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`, `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- **Auth & Integrations:** `SANCTUM_STATEFUL_DOMAINS`, `SANCTUM_TOKEN_PREFIX`, `GOOGLE_CLIENT_ID`, `GOOGLE_PANDIT_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`, `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, `RAZORPAY_API_KEY`, `RAZORPAY_API_SECRET`, `ABLY_KEY`, `FIREBASE_PROJECT_ID`, `FIREBASE_CREDENTIALS_PATH`
- **Astrology Engine:** `ASTRO_CALCULATION_DRIVER`, `ASTRO_CALCULATION_REMOTE_URL`, `ASTRO_CALCULATION_SERVICE_URL`, `ASTRO_CALCULATION_HMAC_SECRET`, `ASTRO_CALCULATION_CONNECT_TIMEOUT`, `ASTRO_CALCULATION_TIMEOUT`, `ASTRO_CALCULATION_FALLBACK_TO_LOCAL`, `FREE_DAILY_REPORT_LIMIT`, `PANCHANG_ENGINE`, `PANCHANG_JME_MODE`, `JME_LIBRARY_PATH`, `PANCHANG_EPHE_PATH`, `GEOCODING_PROVIDER`

---

## Documentation Maintenance

Update this file (`docs/05_API_AND_INTEGRATIONS.md`) whenever API routes, request/response contracts, external integrations, or required environment variable names change.
