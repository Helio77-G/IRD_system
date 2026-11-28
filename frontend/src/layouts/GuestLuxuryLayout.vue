<script setup>
import { useRouter } from 'vue-router'
import { Crown, Globe, Sparkles } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import { useQrSessionStore } from '@/stores/qrSessionStore'
import { useI18n } from '@/composables/useI18n'

const router = useRouter()
const qrSessionStore = useQrSessionStore()
const { t, locale, changeLanguage } = useI18n()

function toggleLanguage(lang) {
  if (locale.value === lang) return
  changeLanguage(lang)
  toast.success(t('language.switchedToast'), { duration: 1500 })
}
</script>

<template>
  <div class="min-h-screen bg-[#0A0A0A] text-stone-100 relative overflow-hidden">
    <!-- Subtle Champagne Gold Ambient Glow -->
    <div
      class="pointer-events-none fixed -top-40 left-1/2 -translate-x-1/2 h-96 w-[42rem] rounded-full bg-[#D4AF37]/10 blur-[120px]"
    />

    <header class="sticky top-0 z-30 border-b border-amber-500/15 bg-[#0A0A0A]/80 backdrop-blur-md">
      <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3.5 sm:px-6">
        <button
          type="button"
          aria-label="The Aurelia Grand"
          class="flex items-center gap-3 text-left"
          @click="router.push({ name: 'portal.welcome' })"
        >
          <div
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-amber-500/30 bg-[#121212] text-[#D4AF37]"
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

        <div class="flex items-center gap-2.5">
          <!-- Instant EN | မြန်မာ Language Switcher -->
          <div
            class="inline-flex items-center rounded-full border border-amber-500/25 bg-[#121212] p-0.5 text-[11px]"
          >
            <Globe class="ml-2 mr-1 hidden h-3.5 w-3.5 text-[#D4AF37] sm:block" />
            <button
              type="button"
              class="rounded-full px-2.5 py-1 font-semibold transition-all"
              :class="
                locale === 'en'
                  ? 'bg-[#D4AF37] text-[#0A0A0A]'
                  : 'text-stone-400 hover:text-stone-200'
              "
              @click="toggleLanguage('en')"
            >
              EN
            </button>
            <button
              type="button"
              class="rounded-full px-2.5 py-1 font-semibold transition-all"
              :class="
                locale === 'my'
                  ? 'bg-[#D4AF37] text-[#0A0A0A]'
                  : 'text-stone-400 hover:text-stone-200'
              "
              @click="toggleLanguage('my')"
            >
              မြန်မာ
            </button>
          </div>

          <button
            v-if="qrSessionStore.hasActiveSession"
            type="button"
            class="inline-flex items-center gap-1.5 rounded-full border border-amber-500/35 bg-[#D4AF37]/15 px-3 py-1.5 text-xs font-semibold text-[#F5D061]"
            @click="router.push({ name: 'guest.menu' })"
          >
            <Crown v-if="qrSessionStore.room?.is_vip" class="h-3.5 w-3.5" />
            {{ t('brand.suiteLabel', { room: qrSessionStore.room?.room_number }) }}
          </button>

          <span
            v-else
            class="hidden rounded-full border border-amber-500/25 bg-white/5 px-3 py-1 text-xs font-medium text-[#F5D061] md:inline-block"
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
