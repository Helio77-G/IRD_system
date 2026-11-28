<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  ArrowLeft,
  BellRing,
  CheckCircle2,
  ChefHat,
  Clock,
  Crown,
  Loader2,
  Receipt,
  Sparkles,
  UtensilsCrossed,
  XCircle,
} from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import GlassCard from '@/components/common/GlassCard.vue'
import GoldButton from '@/components/common/GoldButton.vue'
import { guestService } from '@/services/guestService'
import { getEchoClient } from '@/services/echoClient'
import { useCurrency } from '@/composables/useCurrency'
import { useI18n } from '@/composables/useI18n'

const route = useRoute()
const router = useRouter()
const { formatMoney } = useCurrency()
const { t } = useI18n()

const order = ref(null)
const loading = ref(true)
const requestingPickup = ref(false)
const cancelling = ref(false)

let subscribedChannel = null

// Phase 3 State Machine: pending -> accepted -> cooking -> ready -> delivered
const steps = computed(() => [
  { key: 'pending', label: t('orders.stepPending'), description: t('orders.stepPendingDesc'), icon: Sparkles },
  { key: 'accepted', label: t('orders.stepConfirmed'), description: t('orders.stepConfirmedDesc'), icon: CheckCircle2 },
  { key: 'cooking', label: t('orders.stepPreparing'), description: t('orders.stepPreparingDesc'), icon: ChefHat },
  { key: 'ready', label: t('orders.stepOnWay'), description: t('orders.stepOnWayDesc'), icon: UtensilsCrossed },
  { key: 'delivered', label: t('orders.stepDelivered'), description: t('orders.stepDeliveredDesc'), icon: Crown },
])

const stepOrder = ['pending', 'accepted', 'cooking', 'ready', 'delivered']

const currentRank = computed(() => {
  if (!order.value || order.value.status === 'cancelled') return -1
  return Math.max(0, stepOrder.indexOf(order.value.status))
})

function isStepCompleted(stepKey) {
  const rank = stepOrder.indexOf(stepKey)
  return currentRank.value >= rank
}

function subscribeLiveUpdates(orderUuid) {
  try {
    const echo = getEchoClient()
    subscribedChannel = `room-order.${orderUuid}`
    echo.private(subscribedChannel).listen('.order.status.updated', (payload) => {
      if (order.value && payload.status) {
        order.value = {
          ...order.value,
          status: payload.status,
          payment_status: payload.payment_status || order.value.payment_status,
          accepted_at: payload.accepted_at ?? order.value.accepted_at,
          cooking_at: payload.cooking_at ?? order.value.cooking_at,
          ready_at: payload.ready_at ?? order.value.ready_at,
          delivered_at: payload.delivered_at ?? order.value.delivered_at,
          cancelled_at: payload.cancelled_at ?? order.value.cancelled_at,
        }
        toast.success(`Order ${order.value.order_number}: ${payload.status.toUpperCase()}`)
      }
    })
  } catch {
    // Graceful fallback if Reverb WebSocket server is offline locally
  }
}

async function fetchOrder() {
  loading.value = true
  try {
    order.value = await guestService.getOrder(String(route.params.uuid))
    if (order.value?.uuid && !subscribedChannel) {
      subscribeLiveUpdates(order.value.uuid)
    }
  } catch {
    toast.error('Could not load order tracking details.')
    router.replace({ name: 'guest.orders' })
  } finally {
    loading.value = false
  }
}

async function handleCancelOrder() {
  if (!order.value || order.value.status !== 'pending' || cancelling.value) return
  cancelling.value = true
  try {
    const res = await guestService.cancelOrder(order.value.uuid)
    order.value = res.order
    toast.success(res.message)
  } catch (err) {
    toast.error(err.response?.data?.message || 'Unable to cancel order.')
  } finally {
    cancelling.value = false
  }
}

async function handleTrayPickup() {
  if (!order.value || requestingPickup.value) return
  requestingPickup.value = true
  try {
    const res = await guestService.requestTrayPickup(order.value.uuid)
    order.value = res.order
    toast.success(res.message)
  } catch {
    toast.error('Unable to notify butler for tray pickup.')
  } finally {
    requestingPickup.value = false
  }
}

onMounted(() => {
  fetchOrder()
})

onBeforeUnmount(() => {
  if (subscribedChannel) {
    try {
      getEchoClient().leave(subscribedChannel)
    } catch {
      // ignore
    }
  }
})
</script>

<template>
  <div class="space-y-8">
    <div class="flex items-center justify-between">
      <button
        type="button"
        class="inline-flex items-center gap-2 text-xs uppercase tracking-widest text-stone-400 hover:text-[#F5D061]"
        @click="router.push({ name: 'guest.menu' })"
      >
        <ArrowLeft class="h-4 w-4" />
        {{ t('orders.backToMenu') }}
      </button>

      <GoldButton variant="outline" @click="fetchOrder">{{ t('orders.refreshStatus') }}</GoldButton>
    </div>

    <div v-if="loading" class="flex items-center justify-center py-16 text-[#F5D061]">
      <Loader2 class="h-7 w-7 animate-spin" />
    </div>

    <div v-else-if="order" class="grid gap-6 lg:grid-cols-5">
      <!-- Live Timeline -->
      <GlassCard class="space-y-6 lg:col-span-3">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-amber-500/15 pb-5">
          <div>
            <p class="text-xs uppercase tracking-[0.2em] text-[#F5D061]">
              {{ t('orders.liveTracker') }}
            </p>
            <h1 class="mt-1 font-serif text-3xl font-semibold text-stone-100">
              {{ order.order_number }}
            </h1>
            <p class="mt-1 text-xs text-stone-400">
              {{ t('brand.suiteLabel', { room: order.room?.room_number }) }} · {{ order.guest_name }}
            </p>
          </div>

          <div
            v-if="order.estimated_delivery_at && order.status !== 'cancelled'"
            class="rounded-xl border border-amber-500/25 bg-[#0A0A0A] px-4 py-2.5 text-right"
          >
            <p class="flex items-center justify-end gap-1.5 text-[11px] uppercase tracking-wider text-stone-400">
              <Clock class="h-3.5 w-3.5 text-[#D4AF37]" />
              {{ t('orders.estimatedArrival') }}
            </p>
            <p class="font-serif text-lg font-semibold text-[#F5D061]">
              {{ new Date(order.estimated_delivery_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) }}
            </p>
          </div>
        </div>

        <!-- Cancelled Notice -->
        <div
          v-if="order.status === 'cancelled'"
          class="flex items-center gap-3 rounded-xl border border-rose-500/40 bg-rose-500/10 px-4 py-4 text-sm text-rose-200"
        >
          <XCircle class="h-5 w-5 shrink-0" />
          <div>
            <p class="font-semibold">Order Cancelled</p>
            <p class="text-xs text-rose-200/80">
              {{ order.cancellation_reason || 'Cancelled while pending. Any PMS folio charge has been voided.' }}
            </p>
          </div>
        </div>

        <ol v-else class="space-y-5">
          <li v-for="step in steps" :key="step.key" class="flex items-start gap-4">
            <div
              class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border transition-all"
              :class="
                isStepCompleted(step.key)
                  ? 'border-[#D4AF37] bg-[#D4AF37]/20 text-[#F5D061] shadow-gold-soft'
                  : 'border-white/10 bg-[#0A0A0A] text-stone-600'
              "
            >
              <component :is="step.icon" class="h-5 w-5" />
            </div>
            <div>
              <p
                class="text-sm font-semibold"
                :class="isStepCompleted(step.key) ? 'text-stone-100' : 'text-stone-500'"
              >
                {{ step.label }}
              </p>
              <p class="text-xs text-stone-400">{{ step.description }}</p>
            </div>
          </li>
        </ol>

        <!-- Actions: Cancel (ONLY while pending) or Tray Pickup -->
        <div v-if="order.status !== 'cancelled'" class="space-y-3 border-t border-amber-500/15 pt-5">
          <button
            v-if="order.status === 'pending'"
            type="button"
            :disabled="cancelling"
            class="flex w-full items-center justify-center gap-2 rounded-xl border border-rose-500/35 bg-rose-500/10 px-4 py-2.5 text-xs font-semibold text-rose-300 transition-all hover:bg-rose-500/20 disabled:opacity-50"
            @click="handleCancelOrder"
          >
            <Loader2 v-if="cancelling" class="h-4 w-4 animate-spin" />
            <XCircle v-else class="h-4 w-4" />
            Cancel Pending Order (Void Folio Charge)
          </button>

          <div
            v-if="order.tray_pickup_requested_at"
            class="flex items-center gap-3 rounded-xl border border-emerald-500/35 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200"
          >
            <BellRing class="h-4 w-4 shrink-0" />
            <span>
              {{
                t('orders.trayRequested', {
                  time: new Date(order.tray_pickup_requested_at).toLocaleTimeString([], {
                    hour: '2-digit',
                    minute: '2-digit',
                  }),
                })
              }}
            </span>
          </div>

          <GoldButton
            v-else
            variant="outline"
            class="w-full"
            :disabled="requestingPickup"
            @click="handleTrayPickup"
          >
            <Loader2 v-if="requestingPickup" class="h-4 w-4 animate-spin" />
            <BellRing v-else class="h-4 w-4" />
            {{ t('orders.requestTrayBtn') }}
          </GoldButton>
        </div>
      </GlassCard>

      <!-- Folio & Receipt -->
      <div class="space-y-6 lg:col-span-2">
        <GlassCard class="space-y-4">
          <div class="flex items-center justify-between">
            <h2 class="flex items-center gap-2 font-serif text-2xl text-stone-100">
              <Receipt class="h-5 w-5 text-[#D4AF37]" />
              {{ t('orders.receiptTitle') }}
            </h2>
            <span class="rounded-full border border-emerald-500/35 bg-emerald-500/10 px-2.5 py-0.5 text-[11px] uppercase tracking-wider text-emerald-300">
              {{ order.payment_status.replaceAll('_', ' ') }}
            </span>
          </div>

          <div
            v-if="order.pms_folio_logs?.length"
            class="rounded-xl border border-amber-500/20 bg-[#0A0A0A] p-3 text-xs space-y-1"
          >
            <p class="font-semibold text-[#F5D061]">{{ t('orders.pmsPosted') }}</p>
            <p class="text-stone-400">
              {{ t('orders.folioLabel') }}:
              <span class="text-stone-200">{{ order.pms_folio_logs[0].pms_folio_number }}</span>
            </p>
            <p class="text-stone-400">
              {{ t('orders.txnLabel') }}:
              <span class="font-mono text-stone-200">{{ order.pms_folio_logs[0].pms_transaction_id }}</span>
            </p>
          </div>

          <div class="space-y-2.5 border-y border-white/10 py-4 text-sm">
            <div v-for="item in order.items" :key="item.id" class="flex justify-between gap-2">
              <div>
                <p class="text-stone-200">
                  <span class="font-semibold text-[#F5D061]">{{ item.quantity }}x</span>
                  {{ item.item_name }}
                </p>
                <p
                  v-for="mod in item.selected_modifiers || []"
                  :key="`${mod.group}-${mod.option}`"
                  class="text-xs text-stone-500"
                >
                  + {{ mod.option }}
                </p>
              </div>
              <span class="text-stone-300">{{ formatMoney(item.line_total, order.currency) }}</span>
            </div>
          </div>

          <div class="space-y-1.5 text-sm">
            <div class="flex justify-between text-stone-400">
              <span>{{ t('checkout.subtotal') }}</span>
              <span>{{ formatMoney(order.subtotal, order.currency) }}</span>
            </div>
            <div class="flex justify-between text-stone-400">
              <span>{{ t('checkout.serviceCharge') }}</span>
              <span>{{ formatMoney(order.service_charge_amount, order.currency) }}</span>
            </div>
            <div class="flex justify-between text-stone-400">
              <span>{{ t('checkout.tax') }}</span>
              <span>{{ formatMoney(order.tax_amount, order.currency) }}</span>
            </div>
            <div v-if="order.tip_amount > 0" class="flex justify-between text-stone-400">
              <span>{{ t('checkout.gratuity') }}</span>
              <span>{{ formatMoney(order.tip_amount, order.currency) }}</span>
            </div>
            <div class="flex justify-between border-t border-amber-500/20 pt-3 font-semibold">
              <span class="text-stone-100">{{ t('orders.totalCharged') }}</span>
              <span class="font-serif text-xl luxury-gold-text">
                {{ formatMoney(order.total_amount, order.currency) }}
              </span>
            </div>
          </div>
        </GlassCard>
      </div>
    </div>
  </div>
</template>
