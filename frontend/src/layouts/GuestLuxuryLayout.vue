<script setup>
import { useRouter } from 'vue-router'
import { CheckCircle2, Crown, Sparkles } from 'lucide-vue-next'
import { useQrSessionStore } from '@/stores/qrSessionStore'
import { useLocaleStore } from '@/stores/localeStore'
import { useI18n } from '@/composables/useI18n'

const router = useRouter()
const qrSessionStore = useQrSessionStore()
const localeStore = useLocaleStore()
const { t, locale, changeLanguage } = useI18n()

function toggleLanguage(lang) {
  if (locale.value === lang) return
  changeLanguage(lang, true)
}
</script>

<template>
  <div class="min-h-screen bg-[#0A0A0A] text-stone-100 relative overflow-hidden">
    <!-- Subtle Champagne Gold Ambient Glow -->
    <div
      class="pointer-events-none fixed -top-40 left-1/2 -translate-x-1/2 h-96 w-[42rem] rounded-full bg-[#D4AF37]/10 blur-[120px]"
    />

    <header class="sticky top-0 z-30 border-b border-amber-500/15 bg-[#0A0A0A]/80 backdrop-blur-md">
      <div class="relative mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3.5 sm:px-6">
        <!-- Left: Luxury Logo -->
        <button
          type="button"
          aria-label="The Aurelia Grand"
          class="flex items-center gap-3 text-left"
          @click="router.push({ name: 'portal.welcome' })"
        >
          <div
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-amber-500/30 bg-[#121212] text-[#D4AF37] shadow-gold-soft"
          >
            <Sparkles class="h-5 w-5" />
          </div>
          <div class="hidden sm:block">
            <p class="font-serif text-lg font-semibold tracking-wide luxury-gold-text sm:text-xl">
              THE AURELIA GRAND
            </p>
            <p class="text-[10px] uppercase tracking-[0.18em] text-stone-400 sm:text-[11px]">
              {{ t('brand.subtitle') }}
            </p>
          </div>
        </button>

        <!-- Center: Inline-Row Navbar Language Toast Alert (Exact same h-9 row as Toggle & Room Badge) -->
        <div
          class="pointer-events-none absolute inset-x-0 top-1/2 z-40 flex -translate-y-1/2 justify-center px-3"
        >
          <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0 -translate-y-3 scale-95"
            enter-to-class="opacity-100 translate-y-0 scale-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="opacity-100 translate-y-0 scale-100"
            leave-to-class="opacity-0 -translate-y-2 scale-95"
          >
            <div
              v-if="localeStore.toastVisible"
              role="status"
              aria-live="polite"
              class="flex h-9 max-w-[calc(100%-1rem)] items-center gap-2 whitespace-nowrap rounded-xl border border-[#D4AF37]/45 bg-[#121212]/95 px-3.5 text-xs font-medium text-stone-100 shadow-gold-glow backdrop-blur-md"
            >
              <CheckCircle2 class="h-3.5 w-3.5 shrink-0 text-[#F5D061]" />
              <span class="truncate">{{ localeStore.toastMessage }}</span>
            </div>
          </Transition>
        </div>

        <!-- Right: Language Toggle & Room Number Badge -->
        <div class="flex items-center gap-2.5">
          <!-- Symmetrical Luxury Sliding Language Toggle -->
          <div
            role="group"
            aria-label="Language switcher"
            class="relative grid h-9 w-[124px] grid-cols-2 items-center rounded-xl border border-amber-500/25 bg-white/[0.04] p-1 backdrop-blur-md shadow-[inset_0_1px_1px_rgba(255,255,255,0.06)]"
          >
            <!-- Smooth Sliding Champagne Gold Thumb -->
            <span
              aria-hidden="true"
              class="pointer-events-none absolute inset-y-1 left-1 w-[calc(50%-4px)] rounded-lg bg-gradient-to-b from-[#F5D061] via-[#DFB93F] to-[#B99220] shadow-[0_2px_12px_rgba(212,175,55,0.35)] ring-1 ring-inset ring-white/30 transition-transform duration-300 ease-out"
              :class="locale === 'my' ? 'translate-x-full' : 'translate-x-0'"
            />

            <button
              type="button"
              class="relative z-10 flex h-full items-center justify-center text-[11px] font-semibold leading-none tracking-wider transition-colors duration-200"
              :class="locale === 'en' ? 'text-[#0A0A0A]' : 'text-stone-400 hover:text-stone-100'"
              @click="toggleLanguage('en')"
            >
              EN
            </button>

            <button
              type="button"
              class="relative z-10 flex h-full items-center justify-center text-[11px] font-semibold leading-none transition-colors duration-200"
              :class="locale === 'my' ? 'text-[#0A0A0A]' : 'text-stone-400 hover:text-stone-100'"
              @click="toggleLanguage('my')"
            >
              မြန်မာ
            </button>
          </div>

          <button
            v-if="qrSessionStore.hasActiveSession"
            type="button"
            class="inline-flex h-9 items-center gap-1.5 rounded-xl border border-amber-500/35 bg-[#D4AF37]/12 px-3 text-xs font-semibold text-[#F5D061] transition-all hover:border-[#F5D061]/60 hover:bg-[#D4AF37]/20"
            @click="router.push({ name: 'guest.menu' })"
          >
            <Crown v-if="qrSessionStore.room?.is_vip" class="h-3.5 w-3.5" />
            {{ t('brand.suiteLabel', { room: qrSessionStore.room?.room_number }) }}
          </button>

          <span
            v-else
            class="hidden h-9 items-center rounded-xl border border-amber-500/20 bg-white/[0.04] px-3.5 text-xs font-medium text-[#F5D061] md:inline-flex"
          >
            {{ t('brand.conciergeBadge') }}
          </span>
        </div>
      </div>
    </header>

    <main class="relative z-10 mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-10">
      <RouterView />
    </main>
  </div>
</template>
