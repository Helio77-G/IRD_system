# Digital In-Room Dining (IRD) System — Phase 1 Architecture & Database Design

> **Project:** Luxury Hotel Digital In-Room Dining (IRD) System  
> **Phase:** Phase 1 — System Architecture, Folder Structure, Packages & MySQL Database Schema  
> **Architecture:** Strictly Decoupled Monorepo (`/backend` Laravel REST API + `/frontend` Vue 3 SPA)

---

## Strict Technical & Design Constraints

1. **Architecture:** Strictly decoupled `/backend` (Headless Laravel REST API) and `/frontend` (Vue.js 3 SPA). Zero Laravel Blade views, zero Inertia.js.
2. **Frontend Stack:** Vue.js 3 (Composition API with `<script setup>`), Vite, Vue Router, Pinia, Tailwind CSS, and **pure Vanilla JavaScript (`.js`) ONLY** — strictly zero TypeScript (`.ts`, `lang="ts"`, `tsconfig.json`, or `@types/*`).
3. **Backend Stack:** Laravel (latest stable), MySQL 8.0+, Laravel Sanctum, Laravel Reverb (WebSockets), Redis Queue, and Telegram Bot API integration.
4. **UI/UX Luxury Dark Theme:**
   - **Backgrounds:** Deep Obsidian Black (`#0A0A0A` / `#121212`)
   - **Accents:** Champagne / Metallic Gold (`#D4AF37` / `#F5D061`)
   - **Surfaces:** Subtle Glassmorphism (`bg-white/5 backdrop-blur-md border border-amber-500/20`)

---

## 1. System Architecture Overview (စနစ်တည်ဆောက်ပုံ ခြုံငုံသုံးသပ်ချက်)

ကျွန်တော်တို့၏ စနစ်ကို **Strictly Decoupled Monorepo Architecture** ဖြင့် တည်ဆောက်ထားပြီး `/backend` (Laravel Headless REST API) နှင့် `/frontend` (Vue 3 Pure Vanilla JS SPA) တို့ကို လုံးဝ သီးခြားစီ ခွဲထုတ်ထားပါသည်။

```mermaid
flowchart LR
    subgraph Client["Frontend SPA (Vue 3 + Vanilla JS + Tailwind Luxury Dark)"]
        Guest["Guest Mobile Web (QR Scan)"]
        KDS["Kitchen Display System (KDS)"]
        Butler["Butler / Runner Dispatch"]
        Admin["Hotel Admin / Manager Portal"]
    end

    subgraph Backend["Backend REST API (Laravel + Sanctum + Reverb)"]
        API["REST API v1 (JSON Only)"]
        Reverb["Laravel Reverb (WebSockets)"]
        Queue["Redis Queue Workers"]
    end

    subgraph External["Data & Integrations"]
        MySQL[("MySQL 8.0+")]
        Redis[("Redis Cache / Queue")]
        Telegram["Telegram Bot API"]
        PMS["Hotel PMS (OPERA / Mews)"]
    end

    Guest & KDS & Butler & Admin <-->|HTTPS JSON| API
    Guest & KDS & Butler <-->|WSS Real-Time| Reverb
    API --> MySQL
    API --> Redis
    API --> Reverb
    Queue --> Telegram
    Queue --> PMS
    Queue --> MySQL
```

### အဓိက Architecture မူဝါဒ (၅) ချက်

1. **Dual-Layer Security (Guest QR Session vs. Hotel Staff Sanctum):**
   - **ဧည့်သည် (Guest):** အခန်းတွင်းရှိ QR Code ကို Scan ဖတ်လိုက်သည်နှင့် Login/Password ရိုက်စရာမလိုဘဲ `rooms` ၏ `status = occupied` နှင့် `ird_enabled = true` ဖြစ်/မဖြစ် စစ်ဆေးကာ ယာယီသက်တမ်းရှိသော `qr_sessions` token တစ်ခု ထုတ်ပေးပါမည် (`X-QR-Session-Token` header)။ ဧည့်သည် Check-out ထွက်သည်နှင့် ထို session ကို ချက်ချင်း `checked_out` / `revoked` လုပ်မည်ဖြစ်၍ ယခင်ဧည့်သည်က link ဟောင်းဖြင့် ထပ်မှာ၍မရအောင် ကာကွယ်ထားပါသည်။
   - **ဝန်ထမ်း (Admin / Manager / Kitchen / Butler / Front Desk):** **Laravel Sanctum** Bearer Token နှင့် Role-Based Access Control (RBAC) ဖြင့် လုံခြုံစွာ ခွဲခြားထိန်းချုပ်ပါမည်။
2. **Real-Time Live Experience (Laravel Reverb):**
   - `private-kitchen.orders` — Order အသစ်ဝင်လာခြင်း၊ Status ပြောင်းခြင်း၊ Cancellation ဖြစ်ခြင်းများကို KDS တွင် ချက်ချင်းပြသရန်။
   - `private-butler.deliveries` — ဟင်းပွဲအဆင်သင့်ဖြစ်ချိန် (`ready_for_delivery`) နှင့် ဧည့်သည်က Tray Pickup တောင်းဆိုချိန်များကို Butler များထံ ချက်ချင်းအသိပေးရန်။
   - `private-room-order.{orderUuid}` — ဧည့်သည်၏ ဖုန်းပေါ်တွင် *Pending → Confirmed → Preparing → On the Way → Delivered* အဆင့်ဆင့်ကို Real-time မြင်တွေ့နိုင်ရန်။
3. **Asynchronous Reliability (Redis Queue + Telegram + PMS):**
   - Telegram Bot သို့ VIP/Allergy သတိပေးချက်ပို့ခြင်းနှင့် Hotel PMS (Property Management System) သို့ အခန်းဘေလ် (Room Folio) တင်ခြင်းတို့ကို Background Queue Job များဖြင့် လုပ်ဆောင်မည်ဖြစ်၍ API response မြန်ဆန်ပြီး Network error ဖြစ်ပါက Exponential Backoff ဖြင့် အလိုအလျောက် Retry ပြန်လုပ်နိုင်ပါမည်။
4. **Pure Vanilla JS SPA & Luxury UI Design System:**
   - Frontend တစ်ခုလုံးတွင် TypeScript လုံးဝမသုံးဘဲ Pure ES6+ JavaScript နှင့် Vue 3 `<script setup>` ကိုသာ အသုံးပြုပါမည်။
   - Luxury Dark Obsidian (`#0A0A0A`, `#121212`), Champagne/Metallic Gold (`#D4AF37`, `#F5D061`), နှင့် Glassmorphism (`bg-white/5 backdrop-blur-md border border-amber-500/20`) Design Tokens များဖြင့် တည်ဆောက်ပါမည်။
5. **Financial Data Integrity (Snapshot & Idempotency):**
   - Order တင်ချိန်ရှိ ဟင်းပွဲအမည်၊ ဈေးနှုန်းနှင့် PMS Item Code များကို `room_order_items` တွင် Snapshot သိမ်းထားမည်ဖြစ်၍ နောင်တွင် Menu ဈေးနှုန်းပြောင်းလဲသော်လည်း ယခင်ဘေလ်များ မပျက်စီးပါ။
   - PMS သို့ ငွေစာရင်းတင်ရာတွင် `idempotency_key` သုံးထားသဖြင့် Network ပြတ်တောက်ပြီး Retry ပြန်လုပ်သည့်အခါ ဧည့်သည်အား နှစ်ထပ် (Double Charge) မကောက်မိစေရန် အပြည့်အဝ ကာကွယ်ထားပါသည်။

---

## 2. Complete Folder Structure (`/backend` & `/frontend`)

```text
IRD_system/
├── PHASE_1_ARCHITECTURE.md             # Phase 1 Architecture & Schema Specification
├── docker-compose.yml                  # Optional local infrastructure (MySQL, Redis, Reverb)
├── README.md                           # Project setup & deployment guide
│
├── backend/                            # Pure Headless Laravel REST API (NO Blade, NO Inertia)
│   ├── app/
│   │   ├── Actions/                    # Single-responsibility business actions
│   │   │   ├── Order/
│   │   │   │   ├── CreateRoomOrderAction.php
│   │   │   │   ├── UpdateOrderStatusAction.php
│   │   │   │   ├── CancelRoomOrderAction.php
│   │   │   │   └── RequestTrayPickupAction.php
│   │   │   └── QrSession/
│   │   │       ├── StartQrSessionAction.php
│   │   │       └── RevokeRoomSessionsAction.php
│   │   ├── Enums/                      # PHP 8.2+ Backed Enums
│   │   │   ├── RoomStatus.php
│   │   │   ├── QrSessionStatus.php
│   │   │   ├── KitchenStation.php
│   │   │   ├── OrderStatus.php
│   │   │   ├── PaymentMethod.php
│   │   │   ├── PaymentStatus.php
│   │   │   └── PmsFolioAction.php
│   │   ├── Events/                     # Broadcast events via Laravel Reverb
│   │   │   ├── OrderPlaced.php
│   │   │   ├── OrderStatusUpdated.php
│   │   │   ├── OrderItemStatusUpdated.php
│   │   │   ├── TrayPickupRequested.php
│   │   │   └── MenuItemAvailabilityChanged.php
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   │   └── Api/
│   │   │   │       └── V1/
│   │   │   │           ├── Auth/
│   │   │   │           │   └── StaffAuthController.php
│   │   │   │           ├── Guest/
│   │   │   │           │   ├── QrSessionController.php
│   │   │   │           │   ├── GuestMenuController.php
│   │   │   │           │   └── GuestOrderController.php
│   │   │   │           ├── Kitchen/
│   │   │   │           │   ├── KdsOrderController.php
│   │   │   │           │   ├── ButlerDeliveryController.php
│   │   │   │           │   └── KitchenMenuToggleController.php
│   │   │   │           ├── Admin/
│   │   │   │           │   ├── DashboardAnalyticsController.php
│   │   │   │           │   ├── RoomController.php
│   │   │   │           │   ├── MenuCategoryController.php
│   │   │   │           │   ├── MenuItemController.php
│   │   │   │           │   ├── OrderManagementController.php
│   │   │   │           │   └── PmsFolioLogController.php
│   │   │   │           └── Webhook/
│   │   │   │               ├── PmsWebhookController.php        # Check-in / Check-out sync
│   │   │   │               └── TelegramWebhookController.php   # Optional callback acknowledgment
│   │   │   ├── Middleware/
│   │   │   │   ├── ForceJsonResponse.php
│   │   │   │   ├── VerifyQrSession.php                         # Validates X-QR-Session-Token
│   │   │   │   └── EnsureRoomIrdActive.php
│   │   │   ├── Requests/               # Dedicated FormRequest validation classes
│   │   │   │   ├── Guest/
│   │   │   │   │   ├── StartQrSessionRequest.php
│   │   │   │   │   └── PlaceRoomOrderRequest.php
│   │   │   │   ├── Kitchen/
│   │   │   │   │   └── UpdateOrderStatusRequest.php
│   │   │   │   └── Admin/
│   │   │   │       ├── StoreRoomRequest.php
│   │   │   │       ├── StoreMenuCategoryRequest.php
│   │   │   │       └── StoreMenuItemRequest.php
│   │   │   └── Resources/              # API JSON Transformers
│   │   │       ├── RoomResource.php
│   │   │       ├── QrSessionResource.php
│   │   │       ├── MenuCategoryResource.php
│   │   │       ├── MenuItemResource.php
│   │   │       ├── RoomOrderResource.php
│   │   │       ├── RoomOrderItemResource.php
│   │   │       └── PmsFolioLogResource.php
│   │   ├── Jobs/                       # Queued background jobs (Redis)
│   │   │   ├── SendTelegramOrderAlertJob.php
│   │   │   ├── UpdateTelegramOrderMessageJob.php
│   │   │   ├── PostOrderChargeToPmsJob.php
│   │   │   └── VoidPmsFolioChargeJob.php
│   │   ├── Models/
│   │   │   ├── User.php                # Hotel staff (Admin, Manager, Kitchen, Butler, Front Desk)
│   │   │   ├── Room.php
│   │   │   ├── QrSession.php
│   │   │   ├── MenuCategory.php
│   │   │   ├── MenuItem.php
│   │   │   ├── RoomOrder.php
│   │   │   ├── RoomOrderItem.php
│   │   │   └── PmsFolioLog.php
│   │   ├── Policies/
│   │   │   ├── RoomOrderPolicy.php
│   │   │   └── PmsFolioLogPolicy.php
│   │   └── Services/                   # Domain & 3rd-party integration services
│   │       ├── PricingCalculatorService.php
│   │       ├── QrCodeGeneratorService.php
│   │       ├── TelegramBotService.php
│   │       └── Pms/
│   │           ├── Contracts/
│   │           │   └── PmsAdapterInterface.php
│   │           ├── OperaCloudAdapter.php
│   │           ├── MockPmsAdapter.php
│   │           └── PmsFolioService.php
│   ├── bootstrap/
│   │   └── app.php                     # API routing, middleware & JSON exception rendering
│   ├── config/
│   │   ├── broadcasting.php
│   │   ├── cors.php                    # Configured for Vue SPA origin
│   │   ├── reverb.php
│   │   ├── sanctum.php
│   │   └── ird.php                     # Hotel config (tax, service charge, Telegram, PMS)
│   ├── database/
│   │   ├── factories/
│   │   ├── migrations/                 # All 7 core IRD tables + users & Spatie permission tables
│   │   └── seeders/
│   │       ├── RoleAndStaffSeeder.php
│   │       ├── LuxuryRoomSeeder.php
│   │       └── LuxuryMenuSeeder.php
│   ├── routes/
│   │   ├── api.php                     # Versioned /api/v1/... endpoints
│   │   ├── channels.php                # Private Reverb WebSocket channel auth
│   │   └── console.php                 # Scheduled tasks (expire stale QR sessions, retry PMS)
│   ├── tests/
│   │   ├── Feature/
│   │   └── Unit/
│   ├── .env.example
│   └── composer.json
│
└── frontend/                           # Pure Vue 3 SPA (Vanilla JS ONLY - ZERO TypeScript)
    ├── public/
    │   └── favicon.svg
    ├── src/
    │   ├── assets/
    │   │   ├── images/
    │   │   └── styles/
    │   │       └── main.css            # Tailwind directives + Obsidian/Gold Glassmorphism tokens
    │   ├── components/
    │   │   ├── common/                 # Reusable Luxury UI primitives
    │   │   │   ├── GlassCard.vue
    │   │   │   ├── GoldButton.vue
    │   │   │   ├── LuxuryModal.vue
    │   │   │   ├── LuxuryInput.vue
    │   │   │   ├── StatusBadge.vue
    │   │   │   └── LuxurySkeleton.vue
    │   │   ├── guest/                  # In-Room Guest mobile-first components
    │   │   │   ├── GuestHeaderBar.vue
    │   │   │   ├── CategoryRail.vue
    │   │   │   ├── MenuItemCard.vue
    │   │   │   ├── ItemModifierSheet.vue
    │   │   │   ├── FloatingCartBar.vue
    │   │   │   ├── CartDrawer.vue
    │   │   │   ├── OrderProgressStepper.vue
    │   │   │   └── DietaryAllergenBadges.vue
    │   │   ├── kitchen/                # KDS & Butler components
    │   │   │   ├── KdsTicketCard.vue
    │   │   │   ├── KdsStationFilter.vue
    │   │   │   ├── PrepElapsedTimer.vue
    │   │   │   └── AllergyWarningBanner.vue
    │   │   └── admin/                  # Back-office management components
    │   │       ├── RoomQrCodeModal.vue
    │   │       ├── MenuItemFormModal.vue
    │   │       ├── PmsLogDetailDrawer.vue
    │   │       └── RevenueStatCard.vue
    │   ├── composables/                # Pure JS Composition API hooks
    │   │   ├── useReverbChannel.js
    │   │   ├── useCurrency.js
    │   │   ├── useOrderStatusMeta.js
    │   │   ├── useMenuAvailability.js
    │   │   └── useSoundAlert.js
    │   ├── layouts/
    │   │   ├── GuestLuxuryLayout.vue   # Obsidian mobile-first layout
    │   │   ├── KitchenDisplayLayout.vue# High-contrast full-screen KDS layout
    │   │   └── AdminPortalLayout.vue   # Sidebar + Glass header management layout
    │   ├── router/
    │   │   ├── index.js                # Vue Router + Guest QR / Staff Role navigation guards
    │   │   ├── guestRoutes.js
    │   │   ├── kitchenRoutes.js
    │   │   └── adminRoutes.js
    │   ├── services/                   # Axios API & WebSocket clients (Pure JS)
    │   │   ├── apiClient.js            # Interceptors for Sanctum Token & X-QR-Session-Token
    │   │   ├── echoClient.js           # Laravel Reverb WebSocket connector
    │   │   ├── authService.js
    │   │   ├── qrSessionService.js
    │   │   ├── menuService.js
    │   │   ├── orderService.js
    │   │   ├── kitchenService.js
    │   │   └── adminService.js
    │   ├── stores/                     # Pinia state management (Pure JS)
    │   │   ├── authStore.js
    │   │   ├── qrSessionStore.js
    │   │   ├── menuStore.js
    │   │   ├── cartStore.js            # Persisted cart with modifiers & notes
    │   │   ├── orderStore.js
    │   │   └── kdsStore.js
    │   ├── utils/
    │   │   ├── constants.js
    │   │   ├── formatters.js
    │   │   └── validators.js
    │   ├── views/
    │   │   ├── guest/
    │   │   │   ├── QrEntryView.vue     # /dine/:qrToken -> Validates room & starts session
    │   │   │   ├── MenuExploreView.vue
    │   │   │   ├── CheckoutView.vue
    │   │   │   ├── LiveOrderTrackView.vue
    │   │   │   └── GuestOrderHistoryView.vue
    │   │   ├── kitchen/
    │   │   │   ├── KitchenDisplayView.vue
    │   │   │   └── ButlerDispatchView.vue
    │   │   ├── admin/
    │   │   │   ├── StaffLoginView.vue
    │   │   │   ├── AdminDashboardView.vue
    │   │   │   ├── RoomsQrView.vue
    │   │   │   ├── MenuCatalogView.vue
    │   │   │   ├── OrdersAuditView.vue
    │   │   │   └── PmsFolioLogsView.vue
    │   │   └── errors/
    │   │       ├── SessionExpiredView.vue
    │   │       └── NotFoundView.vue
    │   ├── App.vue
    │   └── main.js
    ├── index.html                      # Google Fonts (Playfair Display / Cormorant Garamond + Inter)
    ├── jsconfig.json                   # Path alias (@ -> ./src) for Vanilla JS (NO tsconfig.json)
    ├── postcss.config.js
    ├── tailwind.config.js              # Luxury Obsidian & Champagne Gold theme extension
    ├── vite.config.js
    ├── .env.example
    └── package.json
```

---

## 3. Required Packages (Composer & NPM)

### 3.1 Backend Packages (`/backend/composer.json`)

| Package Name | Category | Purpose (မြန်မာဘာသာ ရှင်းလင်းချက်) |
| :--- | :--- | :--- |
| `laravel/framework` | Core | နောက်ဆုံးထွက် Stable Laravel REST API Framework (PHP 8.3/8.4) |
| `laravel/sanctum` | Auth | Staff (Admin, Manager, Kitchen, Butler, Front Desk) API Bearer Token Authentication |
| `laravel/reverb` | Real-Time | Laravel First-Party WebSocket Server (KDS & Live Order Tracking အတွက်) |
| `spatie/laravel-permission` | RBAC | ဝန်ထမ်းရာထူးအလိုက် Roles & Permissions (`super_admin`, `manager`, `kitchen`, `butler`, `front_desk`) ခွဲခြားထိန်းချုပ်ရန် |
| `predis/predis` | Queue/Cache | Redis နှင့်ချိတ်ဆက်၍ Queue Workers (Telegram/PMS Jobs), Cache နှင့် Reverb Pub/Sub သုံးရန် |
| `endroid/qr-code` | QR Code | Blade မလိုဘဲ PHP 8.3+ တွင် အခန်းတစ်ခန်းချင်းစီ၏ SVG/PNG QR Code များကို API မှတစ်ဆင့် တိုက်ရိုက်ထုတ်ပေးရန် |
| `spatie/laravel-query-builder` | API Query | Admin Orders, Menu နှင့် PMS Logs များကို Filter/Sort/Include များ သန့်ရှင်းစွာလုပ်ဆောင်ရန် |
| `dedoc/scramble` *(dev)* | API Docs | OpenAPI 3.1 REST API Documentation အလိုအလျောက် ထုတ်ပေးရန် |
| `laravel/pint` *(dev)* | Code Style | PSR-12 / Laravel code formatting ညီညာစေရန် |
| `pestphp/pest` + `pestphp/pest-plugin-laravel` *(dev)* | Testing | API Feature Tests, Order Pricing & PMS Idempotency Unit Tests များရေးသားစစ်ဆေးရန် |

> **Telegram Bot API Note:** Laravel ၏ built-in `Illuminate\Support\Facades\Http` (Guzzle wrapper) ကို အသုံးပြု၍ `TelegramBotService` ရေးသားခြင်းက Dependency bloat နည်းပြီး Queue retry & error handling ကို အပြည့်အဝ ထိန်းချုပ်နိုင်ပါသည်။

### 3.2 Frontend Packages (`/frontend/package.json` — Pure Vanilla JS Only)

> **Zero TypeScript Guarantee:** `typescript`, `vue-tsc`, နှင့် `@types/*` package များ လုံးဝမပါဝင်ပါ။

| Package Name | Category | Purpose (မြန်မာဘာသာ ရှင်းလင်းချက်) |
| :--- | :--- | :--- |
| `vue` (`^3.5`) | Core | Vue 3 Composition API (`<script setup>`) |
| `vue-router` (`^4.4`) | Routing | Guest QR Portal, KDS, Butler နှင့် Admin routes နှင့် Guards များအတွက် |
| `pinia` (`^2.2` / `^3.0`) | State | Auth, QR Session, Menu, Cart နှင့် Live Orders State စီမံရန် |
| `pinia-plugin-persistedstate` | Persistence | ဧည့်သည် Browser refresh/close လုပ်မိသော်လည်း Cart နှင့် QR Session မပျောက်စေရန် |
| `axios` | HTTP Client | Backend REST API ခေါ်ဆိုရန်နှင့် Auth / `X-QR-Session-Token` Interceptors များအတွက် |
| `laravel-echo` + `pusher-js` | Real-Time | Laravel Reverb WebSocket Server နှင့်ချိတ်ဆက်ရန် (Pusher protocol) |
| `lucide-vue-next` | Icons | Luxury Gold Theme နှင့် လိုက်ဖက်သော ပါးလွှာသေသပ်သည့် SVG Icons များ |
| `@vueuse/core` | Utilities | `useDebounceFn`, `useIntervalFn` (KDS timer), `useOnline` စသည့် Ready-made composables များ |
| `vue-sonner` | Notifications | Obsidian & Gold Glassmorphism ဒီဇိုင်းဖြင့် Toast အသိပေးချက်များပြရန် |
| `chart.js` + `vue-chartjs` | Analytics | Admin Dashboard တွင် နေ့စဉ်ဝင်ငွေနှင့် Peak Dining Hours ဂရပ်များပြရန် |
| `vite` + `@vitejs/plugin-vue` *(dev)* | Build Tool | အလွန်မြန်ဆန်သော SPA Dev Server နှင့် Production Bundler |
| `tailwindcss`, `postcss`, `autoprefixer` *(dev)* | Styling | Deep Obsidian, Champagne Gold နှင့် Glassmorphism utility-first CSS |
| `eslint` + `eslint-plugin-vue` + `prettier` *(dev)* | Linting | Pure Vanilla JS နှင့် Vue 3 `<script setup>` ကုဒ်အရည်အသွေး ထိန်းသိမ်းရန် |

---

## 4. MySQL Database Schema, ERD & Relationships

### 4.1 Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS {
        bigint id PK
        string name
        string email UK
        string employee_code UK
        string telegram_chat_id
        boolean is_active
    }

    ROOMS {
        bigint id PK
        string room_number UK
        string pms_room_id UK
        string floor
        string room_type
        char qr_secret_token UK
        enum status
        boolean is_vip
        string current_guest_name
        string current_reservation_id
        boolean ird_enabled
    }

    QR_SESSIONS {
        bigint id PK
        bigint room_id FK
        char session_token UK
        string pms_reservation_id
        string guest_name
        enum status
        timestamp last_activity_at
        timestamp expires_at
        timestamp revoked_at
    }

    MENU_CATEGORIES {
        bigint id PK
        bigint parent_id FK
        string name
        string slug UK
        time available_from
        time available_until
        smallint sort_order
        boolean is_active
    }

    MENU_ITEMS {
        bigint id PK
        bigint category_id FK
        string sku UK
        string pms_item_code
        string name
        string slug UK
        decimal price
        enum kitchen_station
        json dietary_tags
        json allergens
        json modifier_groups
        boolean is_available
        boolean is_featured
    }

    ROOM_ORDERS {
        bigint id PK
        string order_number UK
        uuid uuid UK
        bigint room_id FK
        bigint qr_session_id FK
        bigint assigned_chef_id FK
        bigint assigned_butler_id FK
        string pms_reservation_id
        enum status
        enum payment_method
        enum payment_status
        decimal subtotal
        decimal service_charge_amount
        decimal tax_amount
        decimal total_amount
        timestamp scheduled_for
        timestamp tray_pickup_requested_at
    }

    ROOM_ORDER_ITEMS {
        bigint id PK
        bigint room_order_id FK
        bigint menu_item_id FK
        string item_name
        string pms_item_code
        string kitchen_station
        decimal unit_price
        decimal modifiers_total
        smallint quantity
        decimal line_total
        json selected_modifiers
        enum item_status
    }

    PMS_FOLIO_LOGS {
        bigint id PK
        bigint room_order_id FK
        bigint room_id FK
        bigint initiated_by_user_id FK
        char idempotency_key UK
        string pms_provider
        string pms_reservation_id
        string pms_transaction_id
        enum action_type
        decimal amount
        enum status
        tinyint attempt_count
        timestamp posted_at
    }

    ROOMS ||--o{ QR_SESSIONS : "has many"
    ROOMS ||--o{ ROOM_ORDERS : "receives"
    ROOMS ||--o{ PMS_FOLIO_LOGS : "billed under"
    QR_SESSIONS ||--o{ ROOM_ORDERS : "places"
    MENU_CATEGORIES ||--o{ MENU_CATEGORIES : "subcategories"
    MENU_CATEGORIES ||--o{ MENU_ITEMS : "contains"
    ROOM_ORDERS ||--|{ ROOM_ORDER_ITEMS : "includes"
    MENU_ITEMS ||--o{ ROOM_ORDER_ITEMS : "referenced in"
    ROOM_ORDERS ||--o{ PMS_FOLIO_LOGS : "audited by"
    USERS ||--o{ ROOM_ORDERS : "assigned chef / butler"
    USERS ||--o{ PMS_FOLIO_LOGS : "manual retry / void"
```

### 4.2 Table Design Rationale (Table တစ်ခုချင်းစီ၏ ဒီဇိုင်းရည်ရွယ်ချက်)

1. **`rooms`**: ဟိုတယ်အခန်းများ၏ အချက်အလက်၊ `qr_secret_token` (အခန်းတွင်း QR ပြားပျောက်ဆုံး/ပေါက်ကြားပါက အချိန်မရွေး Regenerate ပြန်လုပ်နိုင်ရန်)၊ PMS မှ Sync လုပ်ထားသော လက်ရှိဧည့်သည်အမည် (`current_guest_name`)၊ Reservation ID နှင့် `is_vip` (VIP ဧည့်သည်ဖြစ်ပါက KDS နှင့် Telegram တွင် Gold Priority alert ပြရန်) တို့ပါဝင်ပါသည်။
2. **`qr_sessions`**: ဧည့်သည် QR ဖတ်လိုက်တိုင်း စတင်သော Session မှတ်တမ်းဖြစ်ပြီး `pms_reservation_id` ကို တွဲသိမ်းထားပါသည်။ Check-out ဖြစ်သည်နှင့် ယခင် session များကို `checked_out` ပြောင်းပစ်နိုင်ရန်နှင့် သတ်မှတ်ချိန် (`expires_at`) ကျော်လျှင် အလိုအလျောက် သက်တမ်းကုန်စေရန် ဒီဇိုင်းထုတ်ထားပါသည်။
3. **`menu_categories`**: Self-referencing `parent_id` ပါဝင်သောကြောင့် *Beverages → Champagne & Vintage Wines* ကဲ့သို့ အမျိုးအစားခွဲနိုင်ပြီး၊ `available_from` နှင့် `available_until` ဖြင့် *Breakfast (06:00–11:00)* သို့မဟုတ် *Late Night Dining (23:00–06:00)* စသည့် အချိန်အလိုက် Menu များကို အလိုအလျောက် အဖွင့်/အပိတ် လုပ်နိုင်ပါသည်။
4. **`menu_items`**: Luxury Hotel အဆင့်နှင့်အညီ `kitchen_station` (Hot Kitchen, Cold Larder, Pastry, Bar, Sommelier)၊ `dietary_tags` (Vegan, Halal, Gluten-Free)၊ `allergens`၊ `modifier_groups` (Steak doneness, Truffle add-on စသည့် JSON options)၊ `pms_item_code` (PMS တွင် Food vs. Alcohol အခွန်ခွဲတင်ရန်) နှင့် မီးဖိုချောင်မှ ချက်ချင်းပစ္စည်းကုန်ကြောင်း ပိတ်နိုင်သော `is_available` (86'd toggle) တို့ ပါဝင်ပါသည်။
5. **`room_orders`**: ငွေကြေးပမာဏအားလုံးကို `DECIMAL(12, 2)` ဖြင့် တိကျစွာ တွက်ချက်သိမ်းဆည်းပြီး၊ `scheduled_for` (မနက်စာ ကြိုတင်မှာယူခြင်း)၊ `guest_count` (ဇွန်းခက်ရင်း အစုံအရေအတွက်)၊ `allergy_notes`၊ `tray_pickup_requested_at` (စားသောက်ပြီးနောက် ဧည့်သည်က ပန်းကန်ဗန်းလာသိမ်းရန် တောင်းဆိုသည့်အချိန်) နှင့် `telegram_message_id` (Order status ပြောင်းတိုင်း Telegram message ကို live edit ပြန်လုပ်ရန်) တို့ပါဝင်ပါသည်။
6. **`room_order_items`**: ဟင်းပွဲအမည်၊ ယူနစ်ဈေးနှုန်း၊ ရွေးချယ်ထားသော Modifiers (`selected_modifiers`) နှင့် Kitchen station တို့ကို Order တင်ချိန်အတိုင်း Snapshot သိမ်းဆည်းထားပါသည်။ `item_status` ပါဝင်သဖြင့် ဘားနှင့် မီးဖိုချောင် နှစ်နေရာခွဲပြင်ဆင်မှုကို သီးခြားခြေရာခံနိုင်ပါသည်။
7. **`pms_folio_logs`**: ဟိုတယ် PMS သို့ Room Charge တင်ခြင်း (`charge`)၊ ပယ်ဖျက်ခြင်း (`void`)၊ ပြန်အမ်းခြင်း (`refund`) အားလုံး၏ Request/Response JSON payload၊ HTTP status၊ Retry အကြိမ်ရေနှင့် `idempotency_key` တို့ကို စနစ်တကျ Audit Log သိမ်းဆည်းထားပါသည်။

---

### 4.3 Complete Laravel Migrations

#### 0. Staff Extension on `users` (`2026_01_01_000000_add_staff_fields_to_users_table.php`)
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('employee_code', 32)->nullable()->unique()->after('email');
            $table->string('telegram_chat_id', 64)->nullable()->after('employee_code');
            $table->boolean('is_active')->default(true)->after('telegram_chat_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['employee_code', 'telegram_chat_id', 'is_active']);
        });
    }
};
```

#### 1. `rooms` (`2026_01_01_000001_create_rooms_table.php`)
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('room_number', 20)->unique();
            $table->string('pms_room_id', 64)->nullable()->unique();
            $table->string('floor', 20)->nullable();
            $table->string('wing', 50)->nullable(); // e.g., Ocean Wing, Royal Tower
            $table->string('room_type', 80); // e.g., Deluxe Suite, Presidential Villa
            $table->char('qr_secret_token', 64)->unique(); // Rotatable token printed on room QR stand
            $table->enum('status', ['vacant', 'occupied', 'maintenance', 'out_of_order'])
                ->default('vacant');
            $table->boolean('is_vip')->default(false);
            $table->string('current_guest_name', 150)->nullable(); // Synced from PMS at check-in
            $table->string('current_reservation_id', 80)->nullable(); // Active PMS reservation/folio ref
            $table->boolean('ird_enabled')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'ird_enabled']);
            $table->index('current_reservation_id');
            $table->index(['floor', 'room_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
```

#### 2. `qr_sessions` (`2026_01_01_000002_create_qr_sessions_table.php`)
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qr_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->char('session_token', 64)->unique(); // Issued to guest SPA via X-QR-Session-Token
            $table->string('pms_reservation_id', 80)->nullable(); // Snapshot of reservation at scan time
            $table->string('guest_name', 150)->nullable();
            $table->string('guest_phone', 30)->nullable();
            $table->string('device_fingerprint', 255)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('language', 10)->default('en');
            $table->enum('status', ['active', 'expired', 'revoked', 'checked_out'])
                ->default('active');
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'status']);
            $table->index('expires_at');
            $table->index('pms_reservation_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_sessions');
    }
};
```

#### 3. `menu_categories` (`2026_01_01_000003_create_menu_categories_table.php`)
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('menu_categories')
                ->nullOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->text('description')->nullable();
            $table->string('image_url', 500)->nullable();
            $table->time('available_from')->nullable();  // e.g., 06:00:00 (NULL = 24/7)
            $table->time('available_until')->nullable(); // e.g., 11:00:00 (supports overnight windows)
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'sort_order']);
            $table->index('parent_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_categories');
    }
};
```

#### 4. `menu_items` (`2026_01_01_000004_create_menu_items_table.php`)
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('menu_categories')->restrictOnDelete();
            $table->string('sku', 50)->nullable()->unique();
            $table->string('pms_item_code', 64)->nullable(); // Revenue bucket mapping for Hotel PMS
            $table->string('name', 160);
            $table->string('slug', 180)->unique();
            $table->string('short_description', 300)->nullable();
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2);
            $table->char('currency', 3)->default('USD');
            $table->string('image_url', 500)->nullable();
            $table->unsignedSmallInteger('preparation_time_minutes')->default(20);
            $table->unsignedSmallInteger('calories')->nullable();
            $table->enum('kitchen_station', ['hot_kitchen', 'cold_larder', 'pastry', 'bar', 'sommelier'])
                ->default('hot_kitchen');
            $table->json('dietary_tags')->nullable();    // e.g., ["halal", "gluten_free", "signature"]
            $table->json('allergens')->nullable();       // e.g., ["shellfish", "dairy", "nuts"]
            $table->json('modifier_groups')->nullable(); // Structured customization options & surcharges
            $table->boolean('is_available')->default(true); // Real-time 86'd / sold-out toggle from KDS
            $table->boolean('is_featured')->default(false); // Chef's Signature highlight
            $table->boolean('is_alcoholic')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['category_id', 'is_available', 'sort_order']);
            $table->index(['kitchen_station', 'is_available']);
            $table->index('is_featured');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};
```

#### 5. `room_orders` (`2026_01_01_000005_create_room_orders_table.php`)
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 32)->unique(); // Human-readable e.g., IRD-20261128-0042
            $table->uuid('uuid')->unique();               // Public safe ID for API & WebSocket channels
            $table->foreignId('room_id')->constrained('rooms')->restrictOnDelete();
            $table->foreignId('qr_session_id')->nullable()->constrained('qr_sessions')->nullOnDelete();
            $table->foreignId('assigned_chef_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_butler_id')->nullable()->constrained('users')->nullOnDelete();

            // Guest & reservation snapshot at order placement
            $table->string('pms_reservation_id', 80)->nullable();
            $table->string('guest_name', 150)->nullable();
            $table->boolean('is_vip')->default(false);

            // Lifecycle & payment status
            $table->enum('status', [
                'pending',
                'confirmed',
                'preparing',
                'ready_for_delivery',
                'on_the_way',
                'delivered',
                'tray_collected',
                'cancelled',
            ])->default('pending');

            $table->enum('payment_method', [
                'room_folio',
                'card_on_delivery',
                'cash_on_delivery',
                'complimentary',
            ])->default('room_folio');

            $table->enum('payment_status', [
                'unpaid',
                'posted_to_pms',
                'paid',
                'failed',
                'voided',
                'refunded',
            ])->default('unpaid');

            // Financial breakdown (strictly DECIMAL)
            $table->decimal('subtotal', 12, 2);
            $table->decimal('service_charge_rate', 5, 2)->default(10.00);
            $table->decimal('service_charge_amount', 12, 2)->default(0.00);
            $table->decimal('tax_rate', 5, 2)->default(5.00);
            $table->decimal('tax_amount', 12, 2)->default(0.00);
            $table->decimal('delivery_fee', 12, 2)->default(0.00);
            $table->decimal('tip_amount', 12, 2)->default(0.00);
            $table->decimal('discount_amount', 12, 2)->default(0.00);
            $table->decimal('total_amount', 12, 2);
            $table->char('currency', 3)->default('USD');

            // Luxury hospitality details
            $table->unsignedTinyInteger('guest_count')->default(1); // Cutlery & table setup count
            $table->text('special_instructions')->nullable();
            $table->text('allergy_notes')->nullable();
            $table->timestamp('scheduled_for')->nullable(); // NULL = ASAP; populated for pre-orders
            $table->timestamp('estimated_delivery_at')->nullable();

            // Operational timestamps
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('preparing_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('tray_pickup_requested_at')->nullable();
            $table->timestamp('tray_collected_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason', 255)->nullable();

            // External notification reference
            $table->string('telegram_message_id', 64)->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
            $table->index(['room_id', 'created_at']);
            $table->index('payment_status');
            $table->index('scheduled_for');
            $table->index('pms_reservation_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_orders');
    }
};
```

#### 6. `room_order_items` (`2026_01_01_000006_create_room_order_items_table.php`)
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_order_id')->constrained('room_orders')->cascadeOnDelete();
            $table->foreignId('menu_item_id')->nullable()->constrained('menu_items')->nullOnDelete();

            // Immutable snapshots at order time
            $table->string('item_name', 160);
            $table->string('pms_item_code', 64)->nullable();
            $table->string('kitchen_station', 40)->default('hot_kitchen');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('modifiers_total', 12, 2)->default(0.00);
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->decimal('line_total', 12, 2); // (unit_price + modifiers_total) * quantity
            $table->json('selected_modifiers')->nullable();
            $table->string('special_notes', 300)->nullable();

            // Per-item station preparation tracking
            $table->enum('item_status', ['pending', 'preparing', 'ready', 'cancelled'])
                ->default('pending');

            $table->timestamps();

            $table->index(['room_order_id', 'kitchen_station']);
            $table->index('menu_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_order_items');
    }
};
```

#### 7. `pms_folio_logs` (`2026_01_01_000007_create_pms_folio_logs_table.php`)
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pms_folio_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_order_id')->constrained('room_orders')->cascadeOnDelete();
            $table->foreignId('room_id')->constrained('rooms')->restrictOnDelete();
            $table->foreignId('initiated_by_user_id')->nullable()->constrained('users')->nullOnDelete();

            // Idempotency prevents duplicate charges during retries
            $table->char('idempotency_key', 64)->unique();
            $table->string('pms_provider', 50)->default('opera_cloud'); // opera_cloud, mews, mock_pms
            $table->string('pms_reservation_id', 80);
            $table->string('pms_folio_number', 80)->nullable();
            $table->string('pms_transaction_id', 120)->nullable();

            $table->enum('action_type', ['charge', 'void', 'refund', 'adjustment'])
                ->default('charge');
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('USD');

            $table->enum('status', ['pending', 'processing', 'success', 'failed', 'manual_review'])
                ->default('pending');
            $table->unsignedTinyInteger('attempt_count')->default(0);
            $table->unsignedSmallInteger('http_status_code')->nullable();
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->text('error_message')->nullable();

            $table->timestamp('posted_at')->nullable();
            $table->timestamp('next_retry_at')->nullable();
            $table->timestamps();

            $table->index(['room_order_id', 'action_type', 'status']);
            $table->index(['status', 'next_retry_at']);
            $table->index('pms_transaction_id');
            $table->index('pms_reservation_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pms_folio_logs');
    }
};
```

---

### 4.4 Eloquent Model Relationships

```php
// Room.php
public function qrSessions()       { return $this->hasMany(QrSession::class); }
public function activeQrSessions() { return $this->hasMany(QrSession::class)->where('status', 'active'); }
public function orders()           { return $this->hasMany(RoomOrder::class); }
public function pmsFolioLogs()     { return $this->hasMany(PmsFolioLog::class); }

// QrSession.php
public function room()             { return $this->belongsTo(Room::class); }
public function orders()           { return $this->hasMany(RoomOrder::class); }

// MenuCategory.php
public function parent()           { return $this->belongsTo(MenuCategory::class, 'parent_id'); }
public function children()         { return $this->hasMany(MenuCategory::class, 'parent_id'); }
public function items()            { return $this->hasMany(MenuItem::class, 'category_id'); }

// MenuItem.php
public function category()         { return $this->belongsTo(MenuCategory::class, 'category_id'); }
public function orderItems()       { return $this->hasMany(RoomOrderItem::class); }

// RoomOrder.php
public function room()             { return $this->belongsTo(Room::class); }
public function qrSession()        { return $this->belongsTo(QrSession::class); }
public function assignedChef()     { return $this->belongsTo(User::class, 'assigned_chef_id'); }
public function assignedButler()   { return $this->belongsTo(User::class, 'assigned_butler_id'); }
public function items()            { return $this->hasMany(RoomOrderItem::class); }
public function pmsFolioLogs()     { return $this->hasMany(PmsFolioLog::class); }

// RoomOrderItem.php
public function order()            { return $this->belongsTo(RoomOrder::class, 'room_order_id'); }
public function menuItem()         { return $this->belongsTo(MenuItem::class); }

// PmsFolioLog.php
public function order()            { return $this->belongsTo(RoomOrder::class, 'room_order_id'); }
public function room()             { return $this->belongsTo(Room::class); }
public function initiatedBy()      { return $this->belongsTo(User::class, 'initiated_by_user_id'); }
```

---

## 5. Luxury UI/UX Design Tokens Reference (Tailwind CSS — Pure JS)

Frontend `/frontend/tailwind.config.js` တွင် ထည့်သွင်းအသုံးပြုမည့် Luxury Dark Obsidian & Champagne Gold Theme Tokens များမှာ အောက်ပါအတိုင်းဖြစ်ပါသည်။

```js
// tailwind.config.js (Pure Vanilla JavaScript)
export default {
  content: ['./index.html', './src/**/*.{vue,js}'],
  theme: {
    extend: {
      colors: {
        obsidian: {
          950: '#0A0A0A', // Primary luxury canvas background
          900: '#121212', // Elevated surface background
          800: '#1A1A1A', // Subtle card hover state
        },
        gold: {
          400: '#F5D061', // Bright metallic gold highlight
          500: '#D4AF37', // Primary champagne gold accent
          600: '#B59024', // Pressed/active gold tone
        },
      },
      fontFamily: {
        serif: ['"Cormorant Garamond"', '"Playfair Display"', 'serif'],
        sans: ['Inter', '"Plus Jakarta Sans"', 'sans-serif'],
      },
      boxShadow: {
        'gold-glow': '0 0 24px rgba(212, 175, 55, 0.18)',
      },
    },
  },
  plugins: [],
}
```

Reusable Glassmorphism Surface Class:
```css
/* src/assets/styles/main.css */
@layer components {
  .luxury-glass {
    @apply bg-white/5 backdrop-blur-md border border-amber-500/20 rounded-2xl;
  }

  .luxury-gold-gradient {
    @apply bg-gradient-to-r from-[#D4AF37] via-[#F5D061] to-[#D4AF37] text-[#0A0A0A] font-semibold;
  }
}
```
