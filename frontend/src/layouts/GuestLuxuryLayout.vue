<script setup>
import { useRouter } from 'vue-router'
import { Crown, Sparkles } from 'lucide-vue-next'
import { useQrSessionStore } from '@/stores/qrSessionStore'

const router = useRouter()
const qrSessionStore = useQrSessionStore()
</script>

<template>
  <div class="min-h-screen bg-[#0A0A0A] text-stone-100 relative overflow-hidden">
    <!-- Subtle Champagne Gold Ambient Glow -->
    <div
      class="pointer-events-none fixed -top-40 left-1/2 -translate-x-1/2 h-96 w-[42rem] rounded-full bg-[#D4AF37]/10 blur-[120px]"
    />

    <header class="sticky top-0 z-30 border-b border-amber-500/15 bg-[#0A0A0A]/80 backdrop-blur-md">
      <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
        <button
          type="button"
          class="flex items-center gap-3 text-left"
          @click="router.push({ name: 'portal.welcome' })"
        >
          <div
            class="flex h-10 w-10 items-center justify-center rounded-xl border border-amber-500/30 bg-[#121212] text-[#D4AF37]"
          >
            <Sparkles class="h-5 w-5" />
          </div>
          <div>
            <p class="font-serif text-xl font-semibold tracking-wide luxury-gold-text">
              THE AURELIA GRAND
            </p>
            <p class="text-[11px] uppercase tracking-[0.22em] text-stone-400">
              Private In-Room Dining
            </p>
          </div>
        </button>

        <button
          v-if="qrSessionStore.hasActiveSession"
          type="button"
          class="inline-flex items-center gap-2 rounded-full border border-amber-500/35 bg-[#D4AF37]/15 px-3.5 py-1.5 text-xs font-semibold text-[#F5D061]"
          @click="router.push({ name: 'guest.menu' })"
        >
          <Crown v-if="qrSessionStore.room?.is_vip" class="h-3.5 w-3.5" />
          Suite {{ qrSessionStore.room?.room_number }}
        </button>

        <span
          v-else
          class="rounded-full border border-amber-500/25 bg-white/5 px-3 py-1 text-xs font-medium text-[#F5D061]"
        >
          24-Hour Concierge Service
        </span>
      </div>
    </header>

    <main class="relative z-10 mx-auto max-w-6xl px-6 py-10">
      <RouterView />
    </main>
  </div>
</template>
