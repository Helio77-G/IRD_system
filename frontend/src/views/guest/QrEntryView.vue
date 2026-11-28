<script setup>
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ArrowLeft, ArrowRight, Crown, DoorClosed, KeyRound, Loader2, Lock, QrCode, Sparkles } from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import GlassCard from '@/components/common/GlassCard.vue'
import GoldButton from '@/components/common/GoldButton.vue'
import { guestService } from '@/services/guestService'
import { useQrSessionStore } from '@/stores/qrSessionStore'
import { useLocaleStore } from '@/stores/localeStore'
import { useI18n } from '@/composables/useI18n'

const route = useRoute()
const router = useRouter()
const qrSessionStore = useQrSessionStore()
const localeStore = useLocaleStore()
const { t } = useI18n()

const demoRooms = ref([])
const loadingRooms = ref(false)
const startingToken = ref(null)
const manualToken = ref('')
const errorMessage = ref('')

async function activateSuiteSession(qrToken, demoPinHint = null) {
  if (!qrToken) return
  errorMessage.value = ''
  startingToken.value = qrToken

  try {
    const res = await guestService.startQrSession(qrToken)
    qrSessionStore.setSession(res.session, demoPinHint)
    localeStore.resetChoice()

    // Immediately show the two Language Choice Cards (English & Burmese) after scanning QR
    router.replace({ name: 'guest.languageSelect' })
  } catch (err) {
    const msg =
      err.response?.data?.errors?.qr_secret_token?.[0] ||
      err.response?.data?.message ||
      'Unable to authenticate suite QR code.'
    errorMessage.value = msg
    toast.error(msg)
  } finally {
    startingToken.value = null
  }
}

async function fetchDemoSuites() {
  loadingRooms.value = true
  try {
    demoRooms.value = await guestService.getDemoRooms()
  } catch {
    errorMessage.value = 'Could not load suite directory. Ensure the Laravel API server is running.'
  } finally {
    loadingRooms.value = false
  }
}

onMounted(async () => {
  if (route.params.qrToken) {
    await activateSuiteSession(String(route.params.qrToken))
    return
  }

  await fetchDemoSuites()
})
</script>

<template>
  <div class="space-y-6 sm:space-y-8">
    <!-- Top Action Bar -->
    <div class="flex items-center justify-between gap-3">
      <button
        type="button"
        class="inline-flex items-center gap-1.5 rounded-full border border-white/10 bg-white/[0.04] px-3 py-1.5 text-[11px] font-medium text-stone-300 transition-all hover:border-amber-500/35 hover:text-[#F5D061]"
        @click="router.push({ name: 'portal.welcome' })"
      >
        <ArrowLeft class="h-3.5 w-3.5" />
        <span>{{ t('qrEntry.backToPortal') }}</span>
      </button>

      <button
        v-if="qrSessionStore.hasActiveSession"
        type="button"
        class="inline-flex items-center gap-1.5 rounded-full border border-amber-500/40 bg-[#D4AF37]/15 px-3.5 py-1.5 text-[11px] font-semibold text-[#F5D061] shadow-gold-soft transition-all hover:-translate-y-0.5 hover:bg-[#D4AF37]/25"
        @click="router.push({ name: 'guest.menu' })"
      >
        <span>{{ t('qrEntry.resumeSuite', { room: qrSessionStore.room?.room_number }) }}</span>
        <ArrowRight class="h-3 w-3" />
      </button>
    </div>

    <!-- Header Banner -->
    <GlassCard :padded="false" class="luxury-fly-card p-5 sm:p-7">
      <div class="max-w-2xl space-y-2.5">
        <div
          class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border border-amber-500/30 bg-[#121212] px-2.5 py-1 text-[10px] font-medium uppercase tracking-[0.12em] text-[#F5D061] sm:px-3 sm:text-[11px] sm:tracking-[0.16em]"
        >
          <QrCode class="h-3 w-3 shrink-0 sm:h-3.5 sm:w-3.5" />
          <span>{{ t('qrEntry.badge') }}</span>
        </div>
        <h1 class="font-serif text-xl font-semibold leading-snug text-stone-100 sm:text-3xl">
          {{ t('qrEntry.title') }}
        </h1>
        <p class="text-xs leading-relaxed text-stone-400 sm:text-sm">
          {{ t('qrEntry.subtitle') }}
        </p>
      </div>

      <div
        v-if="errorMessage"
        class="mt-4 rounded-xl border border-rose-500/40 bg-rose-500/10 px-3.5 py-2.5 text-xs text-rose-200 sm:text-sm"
      >
        {{ errorMessage }}
      </div>
    </GlassCard>

    <!-- Demo Suites Grid -->
    <div v-if="loadingRooms" class="flex items-center justify-center py-12 text-[#F5D061]">
      <Loader2 class="h-6 w-6 animate-spin" />
    </div>

    <div v-else class="grid gap-4 sm:gap-5 md:grid-cols-2">
      <div
        v-for="suite in demoRooms"
        :key="suite.id"
        class="luxury-fly-card group flex flex-col justify-between gap-4 p-4 sm:p-6"
      >
        <div class="space-y-2.5">
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <span class="font-serif text-xl font-bold text-[#F5D061] sm:text-2xl">
                {{ t('brand.suiteLabel', { room: suite.room_number }) }}
              </span>
              <span
                v-if="suite.is_vip"
                class="inline-flex items-center gap-1 rounded-full border border-amber-500/40 bg-[#D4AF37]/15 px-2 py-0.5 text-[9px] font-semibold uppercase tracking-widest text-[#F5D061] sm:text-[10px]"
              >
                <Crown class="h-2.5 w-2.5 sm:h-3 sm:w-3" />
                VIP
              </span>
            </div>

            <span
              class="rounded-full px-2.5 py-0.5 text-[10px] font-medium sm:text-[11px]"
              :class="
                suite.status === 'occupied'
                  ? 'border border-emerald-500/35 bg-emerald-500/10 text-emerald-300'
                  : 'border border-stone-600 bg-white/5 text-stone-400'
              "
            >
              {{ suite.status === 'occupied' ? t('qrEntry.statusOccupied') : t('qrEntry.statusVacant') }}
            </span>
          </div>

          <div>
            <p class="text-xs font-medium text-stone-200 sm:text-sm">{{ suite.room_type }}</p>
            <p class="text-[11px] text-stone-400 sm:text-xs">
              {{ suite.wing }} · Floor {{ suite.floor }}
            </p>
          </div>

          <div class="space-y-1 text-[11px] text-stone-300 sm:text-xs">
            <p>
              <span class="text-stone-500">{{ t('qrEntry.registeredGuest') }}: </span>
              {{ suite.current_guest_name || t('qrEntry.unoccupiedText') }}
            </p>
            <p v-if="suite.status === 'occupied'" class="flex items-center gap-1.5 text-stone-400">
              <Lock class="h-3 w-3 shrink-0 text-[#D4AF37]" />
              <span v-if="suite.pin_required">
                {{ t('qrEntry.pinRequiredHint', { pin: suite.demo_pin_hint }) }}
              </span>
              <span v-else>{{ t('qrEntry.vipTrustMode') }}</span>
            </p>
          </div>
        </div>

        <button
          type="button"
          :disabled="startingToken === suite.qr_secret_token"
          class="flex w-full items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-xs font-semibold transition-all duration-300 sm:py-3 sm:text-sm"
          :class="
            suite.status === 'occupied'
              ? 'luxury-fly-btn'
              : 'border border-amber-500/30 bg-white/[0.04] text-[#F5D061] hover:-translate-y-0.5 hover:border-[#F5D061]/60 hover:bg-[#D4AF37]/10'
          "
          @click="activateSuiteSession(suite.qr_secret_token, suite.demo_pin_hint)"
        >
          <Loader2
            v-if="startingToken === suite.qr_secret_token"
            class="h-3.5 w-3.5 animate-spin sm:h-4 sm:w-4"
          />
          <Sparkles v-else-if="suite.status === 'occupied'" class="h-3.5 w-3.5 sm:h-4 sm:w-4" />
          <DoorClosed v-else class="h-3.5 w-3.5 sm:h-4 sm:w-4" />
          <span>
            {{
              suite.status === 'occupied'
                ? t('qrEntry.enterSuiteBtn', { room: suite.room_number })
                : t('qrEntry.testVacantBtn')
            }}
          </span>
          <ArrowRight
            v-if="suite.status === 'occupied'"
            class="h-3.5 w-3.5 transition-transform duration-300 group-hover:translate-x-1"
          />
        </button>
      </div>
    </div>

    <!-- Manual Token Input -->
    <GlassCard :padded="false" class="p-4 sm:p-6">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
        <div class="flex-1 space-y-1.5">
          <label class="flex items-center gap-1.5 text-[11px] uppercase tracking-wider text-stone-400">
            <KeyRound class="h-3.5 w-3.5 text-[#D4AF37]" />
            {{ t('qrEntry.manualLabel') }}
          </label>
          <input
            v-model="manualToken"
            type="text"
            :placeholder="t('qrEntry.manualPlaceholder')"
            class="w-full rounded-xl border border-amber-500/20 bg-[#0A0A0A] px-3.5 py-2 text-xs text-stone-100 placeholder:text-stone-600 focus:border-[#D4AF37] focus:outline-none sm:px-4 sm:py-2.5 sm:text-sm"
          />
        </div>
        <GoldButton
          variant="outline"
          class="text-xs sm:text-sm"
          :disabled="!manualToken.trim() || Boolean(startingToken)"
          @click="activateSuiteSession(manualToken.trim())"
        >
          {{ t('qrEntry.authenticateBtn') }}
        </GoldButton>
      </div>
    </GlassCard>
  </div>
</template>
