<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { ArrowRight, CheckCircle2, Crown, Globe, Loader2, Sparkles } from 'lucide-vue-next'
import { useI18n } from '@/composables/useI18n'
import { useQrSessionStore } from '@/stores/qrSessionStore'

const router = useRouter()
const qrSessionStore = useQrSessionStore()
const { t, locale, changeLanguage } = useI18n()

const selectingLang = ref(null)

function selectLanguage(lang) {
  if (selectingLang.value) return
  selectingLang.value = lang

  changeLanguage(lang, true)
  router.replace({ name: 'guest.menu' })
}
</script>

<template>
  <div class="mx-auto max-w-3xl space-y-6 py-2 sm:space-y-9 sm:py-10">
    <!-- Animated Bilingual Luxury Header -->
    <div class="animate-luxury-drop text-center space-y-2.5 sm:space-y-3.5">
      <div class="inline-flex flex-wrap items-center justify-center gap-1.5 sm:gap-2">
        <span class="inline-flex items-center gap-1 rounded-full border border-emerald-500/35 bg-emerald-500/10 px-2.5 py-0.5 text-[10px] font-medium text-emerald-300 sm:px-3.5 sm:py-1 sm:text-xs">
          <CheckCircle2 class="h-3 w-3 sm:h-3.5 sm:w-3.5" />
          {{ t('language.suiteAuthenticated', { room: qrSessionStore.room?.room_number || '' }) }}
        </span>
        <span
          v-if="qrSessionStore.room?.is_vip"
          class="inline-flex items-center gap-1 rounded-full border border-amber-400/50 bg-[#D4AF37]/20 px-2.5 py-0.5 text-[10px] font-semibold text-[#FAE29C] sm:px-3 sm:py-1 sm:text-xs"
        >
          <Crown class="h-3 w-3 sm:h-3.5 sm:w-3.5" />
          {{ t('language.vipBadge') }}
        </span>
      </div>

      <div class="space-y-1">
        <h1 class="font-serif text-xl font-semibold text-stone-100 sm:text-3xl md:text-4xl">
          <span class="luxury-gold-text">{{ t('language.titleEn') }}</span>
        </h1>
        <p class="text-sm font-medium text-stone-200 sm:text-lg md:text-xl">
          {{ t('language.titleMy') }}
        </p>
      </div>

      <p class="mx-auto max-w-lg text-[11px] leading-relaxed text-stone-400 sm:text-xs">
        {{ t('language.subtitle') }}
      </p>
    </div>

    <!-- Two Luxury Floating Language Choice Cards (Always Side-by-Side) -->
    <div class="grid grid-cols-2 gap-3 sm:gap-5">
      <!-- Card 1: English -->
      <div
        role="button"
        tabindex="0"
        class="luxury-fly-card animate-luxury-drop group flex cursor-pointer flex-col justify-between gap-3.5 p-3.5 sm:gap-5 sm:p-6"
        :class="locale === 'en' ? 'border-[#D4AF37]/65 ring-1 ring-[#D4AF37]/30' : ''"
        style="animation-delay: 60ms"
        @click="selectLanguage('en')"
        @keydown.enter="selectLanguage('en')"
      >
        <div class="pointer-events-none absolute -right-10 -top-10 h-28 w-28 rounded-full bg-[#D4AF37]/12 blur-2xl transition-opacity duration-300 group-hover:opacity-100 sm:h-36 sm:w-36" />

        <div class="space-y-2.5 sm:space-y-4">
          <div class="flex items-center justify-between">
            <div class="flex h-9 w-9 items-center justify-center rounded-xl border border-amber-500/35 bg-[#0F0F0F] font-serif text-sm font-bold text-[#F5D061] shadow-gold-soft sm:h-12 sm:w-12 sm:text-lg">
              EN
            </div>
            <span class="hidden items-center gap-1 rounded-full border border-amber-500/25 bg-white/5 px-2.5 py-0.5 text-[10px] uppercase tracking-widest text-[#F5D061] sm:inline-flex">
              <Globe class="h-3 w-3" />
              English
            </span>
          </div>

          <div class="space-y-0.5 sm:space-y-1.5">
            <h2 class="font-serif text-base font-semibold text-stone-100 sm:text-2xl">
              {{ t('language.enTitle') }}
            </h2>
            <p class="text-[10px] font-medium text-[#D4AF37]/90 sm:text-xs">
              {{ t('language.enSubtitle') }}
            </p>
            <p class="hidden pt-1 text-xs leading-relaxed text-stone-400 sm:block">
              {{ t('language.enDesc') }}
            </p>
          </div>
        </div>

        <button
          type="button"
          :disabled="Boolean(selectingLang)"
          class="luxury-fly-btn flex w-full items-center justify-center gap-1 px-2.5 py-2 text-[11px] sm:gap-2 sm:px-4 sm:py-3 sm:text-xs"
        >
          <Loader2 v-if="selectingLang === 'en'" class="h-3 w-3 shrink-0 animate-spin sm:h-3.5 sm:w-3.5" />
          <Sparkles v-else class="hidden h-3.5 w-3.5 shrink-0 sm:block" />
          <span class="truncate sm:hidden">English</span>
          <span class="hidden truncate sm:inline">{{ t('language.enCta') }}</span>
          <ArrowRight class="h-3 w-3 shrink-0 transition-transform duration-300 group-hover:translate-x-1 sm:h-3.5 sm:w-3.5" />
        </button>
      </div>

      <!-- Card 2: Burmese (မြန်မာဘာသာ) -->
      <div
        role="button"
        tabindex="0"
        class="luxury-fly-card animate-luxury-drop group flex cursor-pointer flex-col justify-between gap-3.5 p-3.5 sm:gap-5 sm:p-6"
        :class="locale === 'my' ? 'border-[#D4AF37]/65 ring-1 ring-[#D4AF37]/30' : ''"
        style="animation-delay: 120ms"
        @click="selectLanguage('my')"
        @keydown.enter="selectLanguage('my')"
      >
        <div class="pointer-events-none absolute -right-10 -top-10 h-28 w-28 rounded-full bg-[#F5D061]/12 blur-2xl transition-opacity duration-300 group-hover:opacity-100 sm:h-36 sm:w-36" />

        <div class="space-y-2.5 sm:space-y-4">
          <div class="flex items-center justify-between">
            <div class="flex h-9 w-9 items-center justify-center rounded-xl border border-amber-500/35 bg-[#0F0F0F] text-[10px] font-bold text-[#F5D061] shadow-gold-soft sm:h-12 sm:w-12 sm:text-xs">
              မြန်မာ
            </div>
            <span class="hidden items-center gap-1 rounded-full border border-amber-500/25 bg-white/5 px-2.5 py-0.5 text-[10px] font-medium text-[#F5D061] sm:inline-flex">
              <Globe class="h-3 w-3" />
              Burmese
            </span>
          </div>

          <div class="space-y-0.5 sm:space-y-1.5">
            <h2 class="text-base font-bold text-stone-100 sm:text-2xl">
              {{ t('language.myTitle') }}
            </h2>
            <p class="text-[10px] font-medium text-[#D4AF37]/90 sm:text-xs">
              {{ t('language.mySubtitle') }}
            </p>
            <p class="hidden pt-1 text-xs leading-relaxed text-stone-400 sm:block">
              {{ t('language.myDesc') }}
            </p>
          </div>
        </div>

        <button
          type="button"
          :disabled="Boolean(selectingLang)"
          class="luxury-fly-btn flex w-full items-center justify-center gap-1 px-2.5 py-2 text-[11px] sm:gap-2 sm:px-4 sm:py-3 sm:text-xs"
        >
          <Loader2 v-if="selectingLang === 'my'" class="h-3 w-3 shrink-0 animate-spin sm:h-3.5 sm:w-3.5" />
          <Sparkles v-else class="hidden h-3.5 w-3.5 shrink-0 sm:block" />
          <span class="truncate sm:hidden">ရွေးချယ်မည်</span>
          <span class="hidden truncate sm:inline">{{ t('language.myCta') }}</span>
          <ArrowRight class="h-3 w-3 shrink-0 transition-transform duration-300 group-hover:translate-x-1 sm:h-3.5 sm:w-3.5" />
        </button>
      </div>
    </div>
  </div>
</template>
