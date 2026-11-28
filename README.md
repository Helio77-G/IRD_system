# Digital In-Room Dining (IRD) System

A decoupled Luxury Hotel Digital In-Room Dining platform built with a headless **Laravel REST API** (`/backend`) and a **Vue.js 3 Pure Vanilla JavaScript SPA** (`/frontend`).

## Architecture & Constraints

- **Backend (`/backend`):** Laravel REST API (JSON only — no Blade, no Inertia), MySQL 8.0+, Laravel Sanctum, Laravel Reverb, Spatie Permissions, Telegram Bot API, and Hotel PMS Folio integration.
- **Frontend (`/frontend`):** Vue.js 3 (`<script setup>` Composition API), Vite, Vue Router, Pinia, Tailwind CSS, and **pure Vanilla JavaScript only** (zero TypeScript).
- **Theme:** Deep Obsidian Black (`#0A0A0A` / `#121212`), Champagne/Metallic Gold (`#D4AF37` / `#F5D061`), and subtle Glassmorphism (`bg-white/5 backdrop-blur-md border border-amber-500/20`).

## Local Development

### 1. Start Infrastructure (Optional Docker)
```bash
docker compose up -d
```

### 2. Backend (`/backend`)
```bash
cd backend
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
# In separate terminals for real-time & queues:
php artisan reverb:start
php artisan queue:work
```

### 3. Frontend (`/frontend`)
```bash
cd frontend
cp .env.example .env
npm run dev
```

See [PHASE_1_ARCHITECTURE.md](./PHASE_1_ARCHITECTURE.md) for the complete architectural blueprint and MySQL schema specification.
# IRD_system
