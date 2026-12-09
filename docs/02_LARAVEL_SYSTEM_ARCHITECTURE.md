# Astro Setu Backend — System Architecture

## 1. Application Layers & Responsibilities

The Laravel backend (`app/`) follows a layered architecture:

1. **Routing Layer (`routes/api.php`, `routes/web.php`, `routes/channels.php`)**: Maps HTTP endpoints and applies Sanctum, Spatie role (`role:Astrologer`), admin session (`auth:admin`, `super_admin`), and rate-limit (`throttle:60,1`, `throttle:api`) middleware.
2. **HTTP Layer (`app/Http/Controllers/Api/`, `app/Http/Requests/`, `app/Http/Resources/`)**: Validates payloads via FormRequests, enforces authorization/ownership, delegates business logic to Services, and formats JSON responses.
3. **Service Layer (`app/Services/`)**: Houses domain logic for Astrology, Pricing, Service Monetization, Jajman CRM, Chat Broadcasting, and Notifications.
4. **Domain / Persistence Layer (`app/Models/`, `database/migrations/`)**: Eloquent models backed by MySQL, using pessimistic row locking (`lockForUpdate()`) for wallet, escrow, and job-lease operations.
5. **CLI & Scheduler Layer (`app/Console/Commands/`, `app/Console/Kernel.php`)**: Runs background workers and periodic maintenance via cron (`astro:calculate-worker`, `monetization:expire-appointments`, `notifications:dispatch`, `chat:retry-broadcasts`) because Hostinger shared hosting has no persistent `supervisord` queue workers.

---

## 2. Authentication & Authorization Architecture

### Dual-Model Sanctum Auth
- **Consumers (`App\Models\User`)**: Authenticate via `AuthController` (`POST /api/{lang?}/login`, `register`, `auth/google`) and receive a Sanctum `personal_access_token`. Protected routes use `auth:sanctum` and resolve `$request->user()` as `User`.
- **Astrologers (`App\Models\Admin`)**: Authenticate via `AdminAuthController` (`POST /api/astrologer/astro-login`, `astro-register`) and receive a Sanctum token on the `Admin` model. Protected routes under `/api/astrologer/*` enforce `['auth:sanctum', 'role:Astrologer']` (Spatie `admin` guard).
- **Web Admins (`App\Models\Admin`)**: Authenticate via session guard `auth:admin` plus `EnsureSuperAdmin` (`super_admin` middleware) on `/admin/*`.

### Data Isolation & Consent
- **Jajman CRM Isolation**: Practitioners only access Jajmans linked in `professional_jajmans` (`admin_id`, `jajman_id`).
- **Customer Consent**: `CustomerAstrologerConsent` (`customer_astrologer_consents`) gates practitioner access to a consumer's personal birth details and Kundli/Daily Insights generation when acting on linked consumer data (`403 consent_required`).

---

## 3. Database Architecture & Key Relationships

MySQL is the single source of truth across 56+ migrations (`database/migrations/`).

```mermaid
erDiagram
    users ||--o{ chat_sessions : initiates
    users ||--o{ user_wallet_transactions : owns
    users ||--o{ appointments : books
    users ||--o{ professional_service_orders : orders
    users ||--o{ user_astrology_profiles : has
    users ||--o{ user_devices : registers

    admins ||--o| astrologers : "has listing"
    admins ||--o{ professional_services : offers
    admins ||--o{ appointments : fulfills
    admins ||--o{ professional_invoices : issues
    admins ||--o{ professional_transactions : records
    admins }o--o{ jajmans : "manages via professional_jajmans"

    jajmans ||--o{ jajman_birth_details : has
    jajmans ||--o{ jajman_kundli_reports : receives
    jajmans ||--o{ consultations : attends

    chat_sessions ||--o{ chats : contains
    professional_services ||--o{ appointments : schedules
    professional_services ||--o{ professional_service_orders : fulfills
```

---

## 4. API Architecture & Versioning

- **Legacy / Consumer & Astrologer Namespace (`/api/*` and `/api/{lang}/*`)**: Supports optional `{lang}` prefix (`en|hi`) handled by `LanguageMiddleware`/route parameters. Used for auth, astrologers, poojas, horoscopes, chat, razorpay, consumer service monetization, and `/api/astrologer/*` (Pandit Setu).
- **Versioned Astrology & Notification Namespace (`/api/v1/*`)**: Used for `geo/cities`, `panchang/daily`, `horoscope/*`, `calculations/{jobId}`, `astrology/profiles*`, `astrology/personalized-insights/*`, `kundli/*`, and `notifications/*`.
- **Public Practitioner Namespace (`/api/public/*`)**: Rate-limited (`60/min`) unauthenticated booking endpoints by practitioner `slug`.

---

## 5. Background Jobs, Queues & Outbox Patterns

`app/Jobs/`, `app/Events/`, `app/Listeners/`, and `app/Notifications/` are intentionally empty. Instead, the backend uses **database-backed workers scheduled via cron** (`app/Console/Kernel.php`):

| Command | Schedule | Mechanism | Purpose |
|---|---|---|---|
| `astro:calculate-worker` | Every minute | DB lease lock (`astrology_calculation_jobs`) | Processes pending Kundli, Panchang, and Personalized Insights jobs sequentially. |
| `monetization:expire-appointments` | Every 5 minutes | DB query + `lockForUpdate()` | Expires pending appointments >24h old and refunds consumer wallet. |
| `notifications:dispatch` | Scheduled / CLI | `Cache::lock` + `notification_deliveries` | Idempotent daily morning briefing push notifications. |
| `chat:retry-broadcasts` | Scheduled / CLI | `chat_broadcast_outbox` | Retries Ably REST publishes that failed during initial HTTP send. |

---

## 6. Messaging Architecture (Ably + MySQL)

```mermaid
sequenceDiagram
    participant App as Flutter App (Astro Setu / Pandit Setu)
    participant API as ChatApiController
    participant DB as MySQL (chats, allowances, wallets)
    participant Ably as Ably REST / Realtime

    App->>API: POST /chat/ably-token (chat_session_id)
    API->>App: Signed TokenRequest (capability: chat:session:{id} subscribe)
    App->>Ably: Subscribe to channel chat:session:{id} (event: message.created)

    App->>API: POST /chat/message/send (chat_session_id, message, client_nonce)
    API->>DB: Verify participant, idempotency (client_nonce), bill allowance/wallet
    API->>DB: Insert row into chats
    API->>Ably: ChatBroadcaster->broadcastMessageCreated()
    alt Ably publish fails
        API->>DB: Enqueue in chat_broadcast_outbox (retried by chat:retry-broadcasts)
    end
    Ably-->>App: Deliver message.created in real time
```

- **Idempotency**: Both `client_nonce` on `chats` and message IDs prevent duplicate sends and duplicate UI rendering.
- **Per-Message Billing**: `ChatApiController::sendMessage` checks `UserAstrologerChatAllowance` (free messages) before debiting `users.wallet_balance` via `PricingService` (20% platform markup).

---

## 7. Notification Architecture (FCM HTTP v1)

- `FirebaseNotificationService` (`app/Services/Notifications/FirebaseNotificationService.php`) uses `google/auth` service account credentials (`FIREBASE_CREDENTIALS_PATH`, `FIREBASE_PROJECT_ID`) to obtain OAuth2 tokens (cached) and call FCM HTTP v1 API.
- Consumer devices are registered in `user_devices` (`POST /api/v1/notifications/devices/register`) with `fcm_token`, `device_id`, `platform`, and `timezone`.
- `ChatNotificationService` sends push notifications for incoming chat messages.
- `DispatchDailyNotificationsCommand` sends personalized daily briefings respecting `user_notification_preferences` and deduplicating via `notification_deliveries`.

---

## 8. Astrology Calculation Architecture

```mermaid
flowchart TD
    REQ["API Request (Kundli / Panchang / Insights)"] --> MGR["CalculationJobManager"]
    MGR -->|Check canonical_key| JOB["astrology_calculation_jobs"]
    JOB -->|Cache Hit| RET["Return 200 OK"]
    JOB -->|Cache Miss| DISP["CalculationDispatcher"]
    DISP -->|driver = remote| REM["RemoteHttpCalculationDriver\n(HMAC-SHA256 -> astro-calc-service:8080)"]
    DISP -->|driver = local / async| QUEUE["Return 202 Accepted (job_id)\nProcessed by astro:calculate-worker"]
    REM -->|Fallback enabled & remote fails| LOC["LocalCalculationDriver\n(PHP CLI FFI -> libjme.so)"]
```

- **Local Ephemeris (`packages/astrology/jpl-moshier-ephemeris-php`)**: Wraps Moshier C library (`libjme.so` / `jme.dll`) via PHP FFI using **True Citra Lahiri** ayanamsha. `NativeEphemerisResolver` enforces `glibc >= 2.28` compatibility on Linux.
- **Panchang Core (`packages/astrology/panchang-core`)**: Computes Tithi, Nakshatra, Yoga, Karana, sunrise/sunset, Muhurta, and festivals.
- **Remote Calculation Microservice (`astro-calc-service/`)**: Standalone PHP 8.4 CLI HTTP daemon (`server.php` on port `8080`) with `ext-ffi` enabled, used in production where web PHP-FPM disables FFI. Secured via HMAC-SHA256 request signatures (`ASTRO_CALCULATION_HMAC_SECRET`).

---

## 9. External Integrations & Architectural Limitations

- **Razorpay (`razorpay/razorpay`)**: Handles wallet top-ups, pooja orders, donations, and premium subscriptions (`PaymentController`, `RazorpayController`), verified via HMAC signature and webhooks.
- **Google OAuth (`google/apiclient`, `laravel/socialite`)**: Verifies Google Sign-In ID tokens for Astro Setu consumers.
- **Shared Hosting Constraints**: Production runs on Hostinger shared hosting (no `supervisord`, no FFI in web FPM, `glibc 2.28`), motivating the cron-based workers, `chat_broadcast_outbox`, and external `astro-calc-service`.

---

## Documentation Maintenance

Update this file (`docs/02_SYSTEM_ARCHITECTURE.md`) when changing authentication guards, database schema relationships, queue/cron architecture, messaging transport, or astrology calculation drivers.
