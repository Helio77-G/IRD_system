<script setup>
import { computed, onMounted, ref } from 'vue'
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
  Truck,
} from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import GlassCard from '@/components/common/GlassCard.vue'
import GoldButton from '@/components/common/GoldButton.vue'
import { guestService } from '@/services/guestService'
import { useCurrency } from '@/composables/useCurrency'

const route = useRoute()
const router = useRouter()
const { formatMoney } = useCurrency()

const order = ref(null)
const loading = ref(true)
const requestingPickup = ref(false)

const steps = [
  { key: 'pending', label: 'Order Received', description: 'Sent directly to executive kitchen & concierge', icon: Sparkles },
  { key: 'confirmed', label: 'Confirmed', description: 'Suite order verified by culinary desk', icon: CheckCircle2 },
  { key: 'preparing', label: 'Chef Preparing', description: 'Freshly seared and plated for your suite', icon: ChefHat },
  { key: 'on_the_way', label: 'Butler En Route', description: 'White-glove delivery on the way to your door', icon: Truck },
  { key: 'delivered', label: 'Delivered In-Suite', description: 'Enjoy your private dining experience', icon: Crown },
]

const stepOrder = ['pending', 'confirmed', 'preparing', 'ready_for_delivery', 'on_the_way', 'delivered', 'tray_collected']

const currentRank = computed(() => {
  if (!order.value) return 0
  return Math.max(0, stepOrder.indexOf(order.value.status))
})

function isStepCompleted(stepKey) {
  const rank = stepOrder.indexOf(stepKey)
  return currentRank.value >= rank
}

async function fetchOrder() {
  loading.value = true
  try {
    order.value = await guestService.getOrder(String(route.params.uuid))
  } catch {
    toast.error('Could not load order tracking details.')
    router.replace({ name: 'guest.orders' })
  } finally {
    loading.value = false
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
        Back to Menu
      </button>

      <GoldButton variant="outline" @click="fetchOrder">Refresh Status</GoldButton>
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
              Live Culinary Tracker
            </p>
            <h1 class="mt-1 font-serif text-3xl font-semibold text-stone-100">
              {{ order.order_number }}
            </h1>
            <p class="mt-1 text-xs text-stone-400">
              Suite {{ order.room?.room_number }} · {{ order.guest_name }}
            </p>
          </div>

          <div
            v-if="order.estimated_delivery_at"
            class="rounded-xl border border-amber-500/25 bg-[#0A0A0A] px-4 py-2.5 text-right"
          >
            <p class="flex items-center justify-end gap-1.5 text-[11px] uppercase tracking-wider text-stone-400">
              <Clock class="h-3.5 w-3.5 text-[#D4AF37]" />
              Estimated Arrival
            </p>
            <p class="font-serif text-lg font-semibold text-[#F5D061]">
              {{ new Date(order.estimated_delivery_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) }}
            </p>
          </div>
        </div>

        <ol class="space-y-5">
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

        <!-- Luxury Tray Pickup Action -->
        <div class="border-t border-amber-500/15 pt-5">
          <div
            v-if="order.tray_pickup_requested_at"
            class="flex items-center gap-3 rounded-xl border border-emerald-500/35 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200"
          >
            <BellRing class="h-4 w-4 shrink-0" />
            <span>
              Tray collection requested at
              {{ new Date(order.tray_pickup_requested_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) }}.
              Your butler will arrive shortly.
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
            Finished Dining? Request Butler Tray Pickup
          </GoldButton>
        </div>
      </GlassCard>

      <!-- Folio & Receipt -->
      <div class="space-y-6 lg:col-span-2">
        <GlassCard class="space-y-4">
          <div class="flex items-center justify-between">
            <h2 class="flex items-center gap-2 font-serif text-2xl text-stone-100">
              <Receipt class="h-5 w-5 text-[#D4AF37]" />
              Suite Receipt
            </h2>
            <span class="rounded-full border border-emerald-500/35 bg-emerald-500/10 px-2.5 py-0.5 text-[11px] uppercase tracking-wider text-emerald-300">
              {{ order.payment_status.replaceAll('_', ' ') }}
            </span>
          </div>

          <div
            v-if="order.pms_folio_logs?.length"
            class="rounded-xl border border-amber-500/20 bg-[#0A0A0A] p-3 text-xs space-y-1"
          >
            <p class="font-semibold text-[#F5D061]">PMS Folio Posted</p>
            <p class="text-stone-400">
              Folio: <span class="text-stone-200">{{ order.pms_folio_logs[0].pms_folio_number }}</span>
            </p>
            <p class="text-stone-400">
              Txn Ref: <span class="font-mono text-stone-200">{{ order.pms_folio_logs[0].pms_transaction_id }}</span>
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
              <span>Subtotal</span>
              <span>{{ formatMoney(order.subtotal, order.currency) }}</span>
            </div>
            <div class="flex justify-between text-stone-400">
              <span>Service Charge ({{ order.service_charge_rate }}%)</span>
              <span>{{ formatMoney(order.service_charge_amount, order.currency) }}</span>
            </div>
            <div class="flex justify-between text-stone-400">
              <span>Tax ({{ order.tax_rate }}%)</span>
              <span>{{ formatMoney(order.tax_amount, order.currency) }}</span>
            </div>
            <div v-if="order.tip_amount > 0" class="flex justify-between text-stone-400">
              <span>Gratuity</span>
              <span>{{ formatMoney(order.tip_amount, order.currency) }}</span>
            </div>
            <div class="flex justify-between border-t border-amber-500/20 pt-3 font-semibold">
              <span class="text-stone-100">Total Charged</span>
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
