<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { ArrowRight, CheckCircle2, Crown, Globe, Loader2, Sparkles } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import GlassCard from '@/components/common/GlassCard.vue'
import { useI18n } from '@/composables/useI18n'
import { useQrSessionStore } from '@/stores/qrSessionStore'

const router = useRouter()
const qrSessionStore = useQrSessionStore()
const { t, locale, changeLanguage } = useI18n()

const selectingLang = ref(null)

function selectLanguage(lang) {
  if (selectingLang.value) return
  selectingLang.value = lang

  changeLanguage(lang)
  toast.success(t('language.switchedToast'), { duration: 1500 })
  router.replace({ name: 'guest.menu' })
}
</script>

<template>
  <div class="mx-auto max-w-4xl space-y-7 py-2 sm:space-y-10 sm:py-10">
    <!-- Animated Bilingual Luxury Header -->
    <div class="animate-luxury-drop text-center space-y-3 sm:space-y-4">
      <div class="inline-flex flex-wrap items-center justify-center gap-2">
        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/35 bg-emerald-500/10 px-3 py-1 text-[11px] font-medium text-emerald-300 sm:px-3.5 sm:text-xs">
          <CheckCircle2 class="h-3.5 w-3.5" />
          {{ t('language.suiteAuthenticated', { room: qrSessionStore.room?.room_number || '' }) }}
        </span>
        <span
          v-if="qrSessionStore.room?.is_vip"
          class="inline-flex items-center gap-1 rounded-full border border-amber-400/50 bg-[#D4AF37]/20 px-2.5 py-1 text-[11px] font-semibold text-[#FAE29C] sm:px-3 sm:text-xs"
        >
          <Crown class="h-3.5 w-3.5" />
          {{ t('language.vipBadge') }}
        </span>
      </div>

      <div class="space-y-1.5 sm:space-y-2">
        <h1 class="font-serif text-2xl font-semibold text-stone-100 sm:text-4xl md:text-5xl">
          <span class="luxury-gold-text">{{ t('language.titleEn') }}</span>
        </h1>
        <p class="text-base font-medium text-stone-200 sm:text-xl md:text-2xl">
          {{ t('language.titleMy') }}
        </p>
      </div>

      <p class="mx-auto max-w-xl text-xs text-stone-400 sm:text-sm">
        {{ t('language.subtitle') }}
      </p>
    </div>

    <!-- Two Luxury Language Choice Cards (Always Side-by-Side on Mobile & Desktop) -->
    <div class="grid grid-cols-2 gap-3 sm:gap-6">
      <!-- Card 1: English -->
      <GlassCard
        :padded="false"
        hoverable
        class="animate-luxury-drop group relative flex cursor-pointer flex-col justify-between gap-4 overflow-hidden p-4 transition-all duration-300 hover:-translate-y-1 hover:border-[#F5D061]/70 hover:shadow-gold-glow sm:gap-6 sm:p-8"
        :class="locale === 'en' ? 'border-[#D4AF37]/60 bg-white/[0.07]' : ''"
        style="animation-delay: 70ms"
        @click="selectLanguage('en')"
      >
        <div class="pointer-events-none absolute -right-12 -top-12 h-32 w-32 rounded-full bg-[#D4AF37]/10 blur-3xl transition-opacity group-hover:opacity-100 sm:h-36 sm:w-36" />

        <div class="space-y-3 sm:space-y-5">
          <div class="flex items-center justify-between">
            <div class="flex h-11 w-11 items-center justify-center rounded-xl border border-amber-500/35 bg-[#121212] font-serif text-base font-bold text-[#F5D061] shadow-gold-soft sm:h-14 sm:w-14 sm:rounded-2xl sm:text-xl">
              EN
            </div>
            <span class="hidden items-center gap-1.5 rounded-full border border-amber-500/25 bg-white/5 px-3 py-1 text-[11px] uppercase tracking-widest text-[#F5D061] sm:inline-flex">
              <Globe class="h-3.5 w-3.5" />
              English
            </span>
          </div>

          <div class="space-y-1 sm:space-y-2">
            <h2 class="font-serif text-xl font-semibold text-stone-100 sm:text-3xl">
              {{ t('language.enTitle') }}
            </h2>
            <p class="text-[11px] font-semibold text-[#D4AF37] sm:text-xs sm:uppercase sm:tracking-[0.2em]">
              {{ t('language.enSubtitle') }}
            </p>
            <p class="hidden pt-1 text-sm leading-relaxed text-stone-400 sm:block">
              {{ t('language.enDesc') }}
            </p>
          </div>
        </div>

        <button
          type="button"
          :disabled="Boolean(selectingLang)"
          class="luxury-gold-btn flex w-full items-center justify-center gap-1.5 rounded-xl px-3 py-2.5 text-xs sm:gap-2 sm:px-5 sm:py-3.5 sm:text-sm"
        >
          <Loader2 v-if="selectingLang === 'en'" class="h-3.5 w-3.5 shrink-0 animate-spin sm:h-4 sm:w-4" />
          <Sparkles v-else class="hidden h-4 w-4 shrink-0 sm:block" />
          <span class="truncate">{{ t('language.enCta') }}</span>
          <ArrowRight class="h-3.5 w-3.5 shrink-0 transition-transform duration-300 group-hover:translate-x-1 sm:h-4 sm:w-4" />
        </button>
      </GlassCard>

      <!-- Card 2: Burmese (မြန်မာဘာသာ) -->
      <GlassCard
        :padded="false"
        hoverable
        class="animate-luxury-drop group relative flex cursor-pointer flex-col justify-between gap-4 overflow-hidden p-4 transition-all duration-300 hover:-translate-y-1 hover:border-[#F5D061]/70 hover:shadow-gold-glow sm:gap-6 sm:p-8"
        :class="locale === 'my' ? 'border-[#D4AF37]/60 bg-white/[0.07]' : ''"
        style="animation-delay: 140ms"
        @click="selectLanguage('my')"
      >
        <div class="pointer-events-none absolute -right-12 -top-12 h-32 w-32 rounded-full bg-[#F5D061]/10 blur-3xl transition-opacity group-hover:opacity-100 sm:h-36 sm:w-36" />

        <div class="space-y-3 sm:space-y-5">
          <div class="flex items-center justify-between">
            <div class="flex h-11 w-11 items-center justify-center rounded-xl border border-amber-500/35 bg-[#121212] text-xs font-bold text-[#F5D061] shadow-gold-soft sm:h-14 sm:w-14 sm:rounded-2xl sm:text-sm">
              မြန်မာ
            </div>
            <span class="hidden items-center gap-1.5 rounded-full border border-amber-500/25 bg-white/5 px-3 py-1 text-[11px] font-medium text-[#F5D061] sm:inline-flex">
              <Globe class="h-3.5 w-3.5" />
              Burmese
            </span>
          </div>

          <div class="space-y-1 sm:space-y-2">
            <h2 class="text-xl font-bold text-stone-100 sm:text-3xl">
              {{ t('language.myTitle') }}
            </h2>
            <p class="text-[11px] font-semibold text-[#D4AF37] sm:text-xs">
              {{ t('language.mySubtitle') }}
            </p>
            <p class="hidden pt-1 text-sm leading-relaxed text-stone-400 sm:block">
              {{ t('language.myDesc') }}
            </p>
          </div>
        </div>

        <button
          type="button"
          :disabled="Boolean(selectingLang)"
          class="luxury-gold-btn flex w-full items-center justify-center gap-1.5 rounded-xl px-3 py-2.5 text-xs sm:gap-2 sm:px-5 sm:py-3.5 sm:text-sm"
        >
          <Loader2 v-if="selectingLang === 'my'" class="h-3.5 w-3.5 shrink-0 animate-spin sm:h-4 sm:w-4" />
          <Sparkles v-else class="hidden h-4 w-4 shrink-0 sm:block" />
          <span class="truncate">{{ t('language.myCta') }}</span>
          <ArrowRight class="h-3.5 w-3.5 shrink-0 transition-transform duration-300 group-hover:translate-x-1 sm:h-4 sm:w-4" />
        </button>
      </GlassCard>
    </div>
  </div>
</template>
