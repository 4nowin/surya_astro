# Astro Setu Backend — Project Overview

## 1. Project Purpose

`astro_setu` (`C:\wamp64\www\astro_setu`) is the central Laravel backend and **single source of truth** for the Astro Setu ecosystem. It powers two separate Flutter mobile applications and an internal web administration panel:

1. **Astro Setu (`C:\Users\rsrav\StudioProjects\astro_setu`)**: The consumer-facing mobile application where end-users (`User` model) access Vedic astrology tools (Kundli, Panchang, Horoscope, Personalized Daily Insights), discover astrologers, book appointments/services, purchase poojas, top up their wallet, and chat with astrologers in real time.
2. **Pandit Setu (`C:\Users\rsrav\StudioProjects\panditsetu`)**: The astrologer-facing SaaS mobile application where practitioners (`Admin` model with the `Astrologer` Spatie role) manage their Jajman (client) CRM, birth details, appointments, availability, service catalog, poojas, invoices/receipts, public booking profile, Astro Setu marketplace listing, Kundli/Panchang reports, and real-time client chats.
3. **Admin Web Panel (`/admin/*`)**: Blade-based web interface for Super Admins (`EnsureSuperAdmin` middleware) to manage users, astrologer applications, service monetization disputes, CMS content (poojas, horoscopes, products, banners, daily insight rules), and engine diagnostics.

> [!IMPORTANT]
> Astro Setu and Pandit Setu are **not** two independent backend systems. Both apps communicate exclusively with this shared Laravel + MySQL backend.

---

## 2. Users and Roles

| Actor | Eloquent Model | Auth Guard / Mechanism | Primary Client |
|---|---|---|---|
| **Consumer (End-User)** | `App\Models\User` | Sanctum Bearer (`auth:sanctum`) | Astro Setu Flutter App |
| **Astrologer / Pandit** | `App\Models\Admin` (Spatie role `Astrologer` on `admin` guard) | Sanctum Bearer (`auth:sanctum` + `role:Astrologer`) | Pandit Setu Flutter App |
| **Super Admin** | `App\Models\Admin` (`isSuperAdmin()`) | Session (`auth:admin` + `super_admin`) / Sanctum (`admin/monetization/*`) | Laravel Blade Web Admin |
| **Public Web Client** | Unauthenticated | Public slug routes (`/api/public/*`, `/p/{slug}`) | Web Browser (Public Booking) |

---

## 3. Major Backend Modules & Implemented Features

| Module | Implemented Capabilities | Consuming App(s) |
|---|---|---|
| **Authentication & Onboarding** | Consumer email/password & Google OAuth login, referral wallet bonus (+10); Astrologer registration/login, Astro Setu listing application & Super Admin approval workflow. | Both |
| **Vedic Astrology Engine** | Dual-driver Moshier ephemeris calculation (`LocalCalculationDriver` FFI & `RemoteHttpCalculationDriver` via `astro-calc-service`), True Citra Lahiri ayanamsha, async `astrology_calculation_jobs` queue, Kundli, Vimshottari Dasha, Yogas/Doshas, Daily Panchang, Daily/Weekly/Monthly/Yearly Horoscope, Personalized Daily Insights, SVG Varga charts, bilingual EN/HI PDF generation. | Both |
| **Jajman CRM & Consent** | Practitioner-isolated Jajman records (`professional_jajmans`), birth details, family links, notes, auto-linking via phone/email (`JajmanAutoLinkService`), duplicate comparison & merge (`JajmanMergeService`), customer data-sharing consent (`CustomerAstrologerConsent`). | Pandit Setu (consent shared with Astro Setu) |
| **Services, Poojas & Appointments** | Practitioner service catalog (consultations, products, ceremonies), pooja management, weekly availability & date exceptions, appointment booking with conflict checks (`AppointmentConflictService`), 24h expiry job (`monetization:expire-appointments`), 12h consumer cancellation cutoff, deliverable orders & attachments. | Both |
| **Public Booking Profile** | Slug-based public practitioner profile (`/p/{slug}`, `/api/public/practitioners/{slug}`), public service visibility, booking request submission, accept/reject/propose-alternative workflow. | Pandit Setu + Public Web |
| **Real-Time Chat & Messaging** | MySQL-persisted chat sessions (`chat_sessions`, `chats`), `client_nonce` idempotency, Ably REST broadcast + `chat_broadcast_outbox` retry, scoped Ably `TokenRequest` minting (`AblyAuthService`), per-message wallet billing & free allowance (`UserAstrologerChatAllowance`). | Both |
| **Wallet, Payments & Invoicing** | Consumer wallet (`users.wallet_balance`, `user_wallet_transactions`), Razorpay order/verify/webhook, 20% platform markup (`PricingService`), ₹149 detailed Kundli report purchase & compensating refunds (`ReportPurchaseService`), practitioner ledger (`professional_transactions`), GST/non-GST invoices & PDF receipts. | Both |
| **Notifications** | FCM HTTP v1 push notifications (`FirebaseNotificationService`), device token registry (`user_devices`), user notification preferences, daily consolidated morning briefing (`notifications:dispatch`), chat message push notifications (`ChatNotificationService`). | Astro Setu (Pandit Setu does not yet register FCM tokens) |

---

## 4. High-Level Architecture

```mermaid
flowchart LR
    AS["Astro Setu\n(Consumer Flutter App)"] -->|HTTPS + Sanctum| API["Laravel 13 API\n(MySQL Source of Truth)"]
    PS["Pandit Setu\n(Astrologer Flutter App)"] -->|HTTPS + Sanctum| API
    WEB["Admin / Public Web\n(Blade + Vite)"] -->|Session / Public| API

    API -->|REST Publish & TokenRequest| ABLY["Ably Realtime\n(chat:session:id)"]
    ABLY -.->|WebSocket Subscribe| AS
    ABLY -.->|WebSocket Subscribe| PS

    API -->|FCM HTTP v1| FCM["Firebase Cloud Messaging"]
    FCM -.->|Push Notifications| AS

    API -->|HMAC-SHA256 HTTP| CALC["astro-calc-service\n(PHP 8.4 CLI + FFI + libjme.so)"]
    API -->|Orders & Webhooks| RZP["Razorpay Gateway"]
```

---

## 5. Technology Stack & External Dependencies

- **Backend Framework:** PHP `^8.3` (platform `8.4.26`), Laravel `^13.0`, MySQL.
- **Authentication & RBAC:** `laravel/sanctum` `^4.0`, `spatie/laravel-permission` `^6.25`, `laravel/socialite` `^5.31`, `google/apiclient` `^2.18`.
- **Realtime & Push:** `ably/ably-php` `1.1.12`, `kreait/firebase-php` `^8.0|^7.10`, `google/auth` `^1.47`.
- **Payments:** `razorpay/razorpay` `^2.9`.
- **Astrology & PDFs:** Local packages `JmeEph\` (`packages/astrology/jpl-moshier-ephemeris-php`) and `JayeshMepani\PanchangCore\` (`packages/astrology/panchang-core`), remote daemon `astro-calc-service/`, `dompdf/dompdf`, `mpdf/mpdf` `^8.3`, `NotoDevanagari` TTF fonts.
- **Frontend (Web Admin):** Vite `^4.0`, TailwindCSS `^3.1`, Bootstrap `^5.2.3`, Alpine.js `^3.4.2`.
- **Testing:** PHPUnit `^12.5.12`, Mockery `^1.6` (~71 unit & feature test files under `tests/`).

---

## 6. Current Implementation Status & Known Discrepancies

- **Chat Source of Truth:** Migrated to **MySQL + Ably**. Legacy `FirebaseChatController` (`POST /api/firebase-chat/store`) and `ChatController` remain in `routes/api.php` for backward compatibility, but neither Flutter app uses Firestore.
- **Astrology Calculation Driver:** Production shared hosting (Hostinger) lacks PHP FFI in web PHP-FPM and has `glibc 2.28` constraints; `RemoteHttpCalculationDriver` delegates calculations to `astro-calc-service` over HMAC-signed HTTP, with `LocalCalculationDriver` available for CLI/local environments.
- **Consumer Kundli PDF:** Backend endpoints (`/api/v1/kundli/reports/purchase`, `/api/v1/kundli/pdf`) are implemented, while the Astro Setu consumer app currently redirects PDF download taps to astrologer discovery.
- **Pandit Setu FCM:** Backend `POST /api/astrologer/save-token` exists, but the Pandit Setu Flutter app currently lacks `firebase_messaging` and does not register device tokens.

---

## Documentation Maintenance

Update this file (`docs/01_PROJECT_OVERVIEW.md`) whenever major modules, user roles, external dependencies, or the relationship between Laravel, Astro Setu, and Pandit Setu change.
