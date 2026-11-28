<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import {
  ArrowRight,
  BellRing,
  ChefHat,
  Crown,
  QrCode,
  ShieldCheck,
  UtensilsCrossed,
} from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import GlassCard from '@/components/common/GlassCard.vue'
import GoldButton from '@/components/common/GoldButton.vue'
import apiClient from '@/services/apiClient'
import { useQrSessionStore } from '@/stores/qrSessionStore'

const router = useRouter()
const qrSessionStore = useQrSessionStore()

const apiStatus = ref('checking')
const hotelName = ref('The Aurelia Grand Luxury Hotel')

async function checkBackendHealth() {
  apiStatus.value = 'checking'
  try {
    const { data } = await apiClient.get('/health')
    apiStatus.value = data.status === 'ok' ? 'connected' : 'offline'
    if (data.hotel) {
      hotelName.value = data.hotel
    }
  } catch {
    apiStatus.value = 'offline'
  }
}

function enterGuestPortal() {
  if (qrSessionStore.hasActiveSession) {
    router.push({ name: 'guest.menu' })
  } else {
    router.push({ name: 'guest.qrEntry' })
  }
}

function handleModuleClick(mod) {
  if (mod.ready && mod.action) {
    mod.action()
    return
  }
  toast.info(`${mod.title} is scheduled for the next implementation phase.`)
}

onMounted(() => {
  checkBackendHealth()
})

const modules = [
  {
    title: 'Guest QR Dining Portal',
    subtitle: 'Passwordless in-suite menu browsing, modifiers, checkout & live tracking',
    icon: QrCode,
    badge: 'Live · Click to Enter',
    ready: true,
    action: enterGuestPortal,
  },
  {
    title: 'Kitchen Display System (KDS)',
    subtitle: 'Real-time station tickets, VIP alerts & instant 86 sold-out toggles',
    icon: ChefHat,
    badge: 'Coming Next',
    ready: false,
  },
  {
    title: 'Butler & Tray Dispatch',
    subtitle: 'White-glove delivery tracking & instant tray collection requests',
    icon: BellRing,
    badge: 'Coming Next',
    ready: false,
  },
  {
    title: 'Executive Admin & PMS Folio',
    subtitle: 'Room QR management, menu curation & idempotent PMS billing logs',
    icon: ShieldCheck,
    badge: 'Coming Next',
    ready: false,
  },
]
</script>

<template>
  <div class="space-y-10">
    <!-- Hero Glass Section -->
    <GlassCard class="relative overflow-hidden p-8 md:p-12">
      <div class="max-w-3xl space-y-5">
        <div class="inline-flex items-center gap-2 rounded-full border border-amber-500/30 bg-[#121212] px-3.5 py-1.5 text-xs uppercase tracking-[0.2em] text-[#F5D061]">
          <Crown class="h-3.5 w-3.5" />
          Digital In-Room Dining System
        </div>

        <h1 class="font-serif text-4xl font-semibold leading-tight text-stone-100 md:text-5xl">
          Bespoke Culinary Service,
          <span class="luxury-gold-text">Delivered to Your Suite.</span>
        </h1>

        <p class="text-base leading-relaxed text-stone-400">
          {{ hotelName }} — Decoupled Laravel REST API &amp; Vue 3 Vanilla JS SPA.
          Experience passwordless suite QR dining with Deep Obsidian surfaces, Champagne Gold accents,
          and automated PMS Folio posting.
        </p>

        <div class="flex flex-wrap items-center gap-4 pt-2">
          <GoldButton @click="enterGuestPortal">
            <QrCode class="h-4 w-4" />
            Enter Guest QR Dining Portal
            <ArrowRight class="h-4 w-4" />
          </GoldButton>

          <GoldButton variant="outline" @click="checkBackendHealth">
            <UtensilsCrossed class="h-4 w-4" />
            Verify API
          </GoldButton>

          <div class="inline-flex items-center gap-2 rounded-xl border border-amber-500/20 bg-[#121212] px-4 py-2.5 text-xs">
            <span
              class="h-2 w-2 rounded-full"
              :class="{
                'bg-emerald-400 animate-pulse': apiStatus === 'connected',
                'bg-amber-400 animate-pulse': apiStatus === 'checking',
                'bg-rose-400': apiStatus === 'offline',
              }"
            />
            <span class="text-stone-300">
              Backend API:
              <strong class="text-[#F5D061] uppercase">{{ apiStatus }}</strong>
            </span>
          </div>
        </div>
      </div>
    </GlassCard>

    <!-- Architecture Modules Grid -->
    <div class="grid gap-5 md:grid-cols-2">
      <GlassCard
        v-for="mod in modules"
        :key="mod.title"
        hoverable
        class="cursor-pointer group"
        :class="mod.ready ? 'border-[#D4AF37]/45 shadow-gold-soft' : 'opacity-80'"
        @click="handleModuleClick(mod)"
      >
        <div class="flex items-start justify-between gap-4">
          <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-amber-500/25 bg-[#121212] text-[#D4AF37]">
            <component :is="mod.icon" class="h-6 w-6" />
          </div>
          <span
            class="rounded-full border px-2.5 py-1 text-[11px] font-medium"
            :class="
              mod.ready
                ? 'border-[#D4AF37]/50 bg-[#D4AF37]/15 text-[#F5D061]'
                : 'border-amber-500/20 bg-white/5 text-stone-400'
            "
          >
            {{ mod.badge }}
          </span>
        </div>

        <h2 class="mt-5 flex items-center justify-between font-serif text-2xl font-semibold text-stone-100">
          <span>{{ mod.title }}</span>
          <ArrowRight
            v-if="mod.ready"
            class="h-5 w-5 text-[#F5D061] transition-transform duration-300 group-hover:translate-x-1"
          />
        </h2>
        <p class="mt-2 text-sm leading-relaxed text-stone-400">
          {{ mod.subtitle }}
        </p>
      </GlassCard>
    </div>
  </div>
</template>
