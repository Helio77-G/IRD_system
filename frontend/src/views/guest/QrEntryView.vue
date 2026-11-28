<script setup>
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ArrowLeft, Crown, DoorClosed, KeyRound, Loader2, Lock, QrCode, Sparkles } from 'lucide-vue-next'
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
  <div class="space-y-8">
    <div class="flex items-center justify-between">
      <button
        type="button"
        class="inline-flex items-center gap-2 text-xs uppercase tracking-widest text-stone-400 hover:text-[#F5D061]"
        @click="router.push({ name: 'portal.welcome' })"
      >
        <ArrowLeft class="h-4 w-4" />
        {{ t('qrEntry.backToPortal') }}
      </button>

      <GoldButton
        v-if="qrSessionStore.hasActiveSession"
        variant="outline"
        @click="router.push({ name: 'guest.menu' })"
      >
        {{ t('qrEntry.resumeSuite', { room: qrSessionStore.room?.room_number }) }}
      </GoldButton>
    </div>

    <!-- Header Banner -->
    <GlassCard class="p-8">
      <div class="max-w-2xl space-y-3">
        <div class="inline-flex items-center gap-2 rounded-full border border-amber-500/30 bg-[#121212] px-3 py-1 text-[11px] uppercase tracking-[0.2em] text-[#F5D061]">
          <QrCode class="h-3.5 w-3.5" />
          {{ t('qrEntry.badge') }}
        </div>
        <h1 class="font-serif text-3xl font-semibold text-stone-100 md:text-4xl">
          {{ t('qrEntry.title') }}
        </h1>
        <p class="text-sm leading-relaxed text-stone-400">
          {{ t('qrEntry.subtitle') }}
        </p>
      </div>

      <div
        v-if="errorMessage"
        class="mt-5 rounded-xl border border-rose-500/40 bg-rose-500/10 px-4 py-3 text-sm text-rose-200"
      >
        {{ errorMessage }}
      </div>
    </GlassCard>

    <!-- Demo Suites Grid -->
    <div v-if="loadingRooms" class="flex items-center justify-center py-12 text-[#F5D061]">
      <Loader2 class="h-6 w-6 animate-spin" />
    </div>

    <div v-else class="grid gap-5 md:grid-cols-2">
      <GlassCard
        v-for="suite in demoRooms"
        :key="suite.id"
        hoverable
        class="flex flex-col justify-between gap-5"
      >
        <div class="space-y-3">
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <span class="font-serif text-2xl font-bold text-[#F5D061]">
                {{ t('brand.suiteLabel', { room: suite.room_number }) }}
              </span>
              <span
                v-if="suite.is_vip"
                class="inline-flex items-center gap-1 rounded-full border border-amber-500/40 bg-[#D4AF37]/15 px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-widest text-[#F5D061]"
              >
                <Crown class="h-3 w-3" />
                VIP
              </span>
            </div>

            <span
              class="rounded-full px-2.5 py-0.5 text-[11px] font-medium"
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
            <p class="text-sm font-medium text-stone-200">{{ suite.room_type }}</p>
            <p class="text-xs text-stone-400">
              {{ suite.wing }} · Floor {{ suite.floor }}
            </p>
          </div>

          <div class="space-y-1 text-xs text-stone-300">
            <p>
              <span class="text-stone-500">{{ t('qrEntry.registeredGuest') }}: </span>
              {{ suite.current_guest_name || t('qrEntry.unoccupiedText') }}
            </p>
            <p v-if="suite.status === 'occupied'" class="flex items-center gap-1.5 text-stone-400">
              <Lock class="h-3 w-3 text-[#D4AF37]" />
              <span v-if="suite.pin_required">
                {{ t('qrEntry.pinRequiredHint', { pin: suite.demo_pin_hint }) }}
              </span>
              <span v-else>{{ t('qrEntry.vipTrustMode') }}</span>
            </p>
          </div>
        </div>

        <GoldButton
          :variant="suite.status === 'occupied' ? 'solid' : 'outline'"
          :disabled="startingToken === suite.qr_secret_token"
          class="w-full"
          @click="activateSuiteSession(suite.qr_secret_token, suite.demo_pin_hint)"
        >
          <Loader2
            v-if="startingToken === suite.qr_secret_token"
            class="h-4 w-4 animate-spin"
          />
          <Sparkles v-else-if="suite.status === 'occupied'" class="h-4 w-4" />
          <DoorClosed v-else class="h-4 w-4" />
          {{
            suite.status === 'occupied'
              ? t('qrEntry.enterSuiteBtn', { room: suite.room_number })
              : t('qrEntry.testVacantBtn')
          }}
        </GoldButton>
      </GlassCard>
    </div>

    <!-- Manual Token Input -->
    <GlassCard>
      <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
        <div class="flex-1 space-y-1.5">
          <label class="flex items-center gap-1.5 text-xs uppercase tracking-wider text-stone-400">
            <KeyRound class="h-3.5 w-3.5 text-[#D4AF37]" />
            {{ t('qrEntry.manualLabel') }}
          </label>
          <input
            v-model="manualToken"
            type="text"
            :placeholder="t('qrEntry.manualPlaceholder')"
            class="w-full rounded-xl border border-amber-500/20 bg-[#0A0A0A] px-4 py-2.5 text-sm text-stone-100 placeholder:text-stone-600 focus:border-[#D4AF37] focus:outline-none"
          />
        </div>
        <GoldButton
          variant="outline"
          :disabled="!manualToken.trim() || Boolean(startingToken)"
          @click="activateSuiteSession(manualToken.trim())"
        >
          {{ t('qrEntry.authenticateBtn') }}
        </GoldButton>
      </div>
    </GlassCard>
  </div>
</template>
