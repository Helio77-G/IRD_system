<script setup>
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import {
  AlertTriangle,
  ArrowLeft,
  CreditCard,
  Hotel,
  KeyRound,
  Loader2,
  ShieldCheck,
  Users,
  Wallet,
} from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import GlassCard from '@/components/common/GlassCard.vue'
import GoldButton from '@/components/common/GoldButton.vue'
import { guestService } from '@/services/guestService'
import { useCartStore } from '@/stores/cartStore'
import { useQrSessionStore } from '@/stores/qrSessionStore'
import { useCurrency } from '@/composables/useCurrency'
import { useI18n } from '@/composables/useI18n'

const router = useRouter()
const cartStore = useCartStore()
const qrSessionStore = useQrSessionStore()
const { formatMoney } = useCurrency()
const { t, localized } = useI18n()

const paymentMethod = ref('charge_to_room')
const tipAmount = ref(0)
const pinCode = ref('')
const pinError = ref('')
const submitting = ref(false)

const tipPresets = [0, 10, 25, 50]

const serviceCharge = computed(() => Number((cartStore.subtotal * 0.1).toFixed(2)))
const taxAmount = computed(() =>
  Number(((cartStore.subtotal + serviceCharge.value) * 0.05).toFixed(2))
)
const grandTotal = computed(() =>
  Number(
    (
      cartStore.subtotal +
      serviceCharge.value +
      taxAmount.value +
      Number(tipAmount.value || 0)
    ).toFixed(2)
  )
)

const paymentOptions = computed(() => [
  {
    value: 'charge_to_room',
    title: t('checkout.payFolioTitle'),
    subtitle: t('checkout.payFolioDesc'),
    icon: Hotel,
  },
  {
    value: 'card_on_delivery',
    title: t('checkout.payCardTitle'),
    subtitle: t('checkout.payCardDesc'),
    icon: CreditCard,
  },
  {
    value: 'cash_on_delivery',
    title: t('checkout.payCashTitle'),
    subtitle: t('checkout.payCashDesc'),
    icon: Wallet,
  },
])

async function submitOrder() {
  if (!cartStore.items.length || submitting.value) return
  pinError.value = ''

  if (qrSessionStore.needsPinForOrder && !pinCode.value.trim()) {
    pinError.value = t('checkout.pinRequiredError')
    toast.error(pinError.value)
    return
  }

  submitting.value = true

  try {
    const payload = {
      items: cartStore.items.map((item) => ({
        menu_item_id: item.menuItemId,
        quantity: item.quantity,
        selected_modifiers: (item.selectedModifiers || []).map((mod) => ({
          group: mod.group,
          option: mod.option,
        })),
        special_notes: item.specialNotes || null,
      })),
      payment_method: paymentMethod.value,
      guest_count: cartStore.guestCount,
      tip_amount: Number(tipAmount.value || 0),
      special_instructions: cartStore.specialInstructions || null,
      allergy_notes: cartStore.allergyNotes || null,
      ...(pinCode.value.trim() ? { pin_code: pinCode.value.trim() } : {}),
    }

    const res = await guestService.placeOrder(payload)
    if (pinCode.value.trim()) {
      qrSessionStore.markPinVerified()
    }
    cartStore.clearCart()
    toast.success(t('checkout.orderSuccess'))
    router.replace({ name: 'guest.orderTrack', params: { uuid: res.order.uuid } })
  } catch (err) {
    const code = err.response?.data?.code
    const message = err.response?.data?.message || t('checkout.orderError')
    if (
      code === 'PIN_VERIFICATION_REQUIRED' ||
      code === 'INVALID_ROOM_PIN' ||
      code === 'PIN_TOO_MANY_ATTEMPTS'
    ) {
      pinError.value = message
    }
    toast.error(message)
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div class="space-y-8">
    <button
      type="button"
      class="inline-flex items-center gap-2 text-xs uppercase tracking-widest text-stone-400 hover:text-[#F5D061]"
      @click="router.push({ name: 'guest.menu' })"
    >
      <ArrowLeft class="h-4 w-4" />
      {{ t('checkout.backToMenu') }}
    </button>

    <div v-if="!cartStore.items.length">
      <GlassCard class="py-12 text-center space-y-4">
        <p class="font-serif text-2xl text-stone-200">{{ t('checkout.emptyTitle') }}</p>
        <GoldButton @click="router.push({ name: 'guest.menu' })">{{ t('checkout.exploreMenu') }}</GoldButton>
      </GlassCard>
    </div>

    <div v-else class="grid gap-6 lg:grid-cols-5">
      <!-- Left Column: Suite Hospitality Details -->
      <div class="space-y-6 lg:col-span-3">
        <GlassCard class="space-y-5">
          <h1 class="font-serif text-3xl font-semibold text-stone-100">
            {{ t('checkout.preferencesTitle', { room: qrSessionStore.room?.room_number }) }}
          </h1>

          <!-- Cutlery / Guest count -->
          <div class="space-y-2">
            <label class="flex items-center gap-2 text-xs uppercase tracking-wider text-stone-400">
              <Users class="h-4 w-4 text-[#D4AF37]" />
              {{ t('checkout.cutleryLabel') }}
            </label>
            <div class="flex flex-wrap gap-2">
              <button
                v-for="count in [1, 2, 3, 4, 6]"
                :key="count"
                type="button"
                class="rounded-xl border px-4 py-2 text-xs font-semibold transition-all"
                :class="
                  cartStore.guestCount === count
                    ? 'border-[#D4AF37] bg-[#D4AF37]/20 text-[#F5D061]'
                    : 'border-white/10 bg-[#0A0A0A] text-stone-400 hover:border-amber-500/30'
                "
                @click="cartStore.guestCount = count"
              >
                {{ count }} {{ count === 1 ? t('checkout.guestSingular') : t('checkout.guestPlural') }}
              </button>
            </div>
          </div>

          <!-- Allergy Notes -->
          <div class="space-y-2">
            <label class="flex items-center gap-2 text-xs uppercase tracking-wider text-amber-300">
              <AlertTriangle class="h-4 w-4 text-[#F5D061]" />
              {{ t('checkout.allergyLabel') }}
            </label>
            <input
              v-model="cartStore.allergyNotes"
              type="text"
              :placeholder="t('checkout.allergyPlaceholder')"
              class="w-full rounded-xl border border-amber-500/30 bg-[#0A0A0A] px-4 py-3 text-sm text-stone-100 placeholder:text-stone-600 focus:border-[#F5D061] focus:outline-none"
            />
          </div>

          <!-- Butler Instructions -->
          <div class="space-y-2">
            <label class="block text-xs uppercase tracking-wider text-stone-400">
              {{ t('checkout.instructionsLabel') }}
            </label>
            <textarea
              v-model="cartStore.specialInstructions"
              rows="2"
              :placeholder="t('checkout.instructionsPlaceholder')"
              class="w-full rounded-xl border border-amber-500/20 bg-[#0A0A0A] px-4 py-3 text-sm text-stone-100 placeholder:text-stone-600 focus:border-[#D4AF37] focus:outline-none"
            />
          </div>
        </GlassCard>

        <!-- Payment Method -->
        <GlassCard class="space-y-4">
          <h2 class="font-serif text-2xl font-semibold text-stone-100">{{ t('checkout.settlementTitle') }}</h2>

          <div class="space-y-3">
            <button
              v-for="opt in paymentOptions"
              :key="opt.value"
              type="button"
              class="flex w-full items-start gap-4 rounded-xl border p-4 text-left transition-all"
              :class="
                paymentMethod === opt.value
                  ? 'border-[#D4AF37] bg-[#D4AF37]/10'
                  : 'border-white/10 bg-[#0A0A0A]/70 hover:border-amber-500/30'
              "
              @click="paymentMethod = opt.value"
            >
              <div class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-amber-500/25 bg-[#121212] text-[#D4AF37]">
                <component :is="opt.icon" class="h-5 w-5" />
              </div>
              <div>
                <p class="text-sm font-semibold text-stone-100">{{ opt.title }}</p>
                <p class="mt-0.5 text-xs text-stone-400">{{ opt.subtitle }}</p>
              </div>
            </button>
          </div>
        </GlassCard>
      </div>

      <!-- Right Column: Invoice Summary & PIN Authorization -->
      <div class="lg:col-span-2">
        <GlassCard class="sticky top-24 space-y-5">
          <h2 class="font-serif text-2xl font-semibold text-stone-100">{{ t('checkout.orderSummary') }}</h2>

          <div class="space-y-3 border-b border-white/10 pb-4">
            <div
              v-for="entry in cartStore.items"
              :key="entry.signature"
              class="flex items-start justify-between gap-3 text-sm"
            >
              <div>
                <p class="text-stone-200">
                  <span class="font-semibold text-[#F5D061]">{{ entry.quantity }}x</span>
                  {{ localized(entry, 'name') }}
                </p>
                <p
                  v-for="mod in entry.selectedModifiers || []"
                  :key="`${mod.group}-${mod.option}`"
                  class="text-xs text-stone-500"
                >
                  + {{ mod.option }}
                </p>
              </div>
              <span class="shrink-0 text-stone-300">
                {{
                  formatMoney(
                    (Number(entry.unitPrice) +
                      (entry.selectedModifiers || []).reduce((s, m) => s + Number(m.price || 0), 0)) *
                      entry.quantity
                  )
                }}
              </span>
            </div>
          </div>

          <!-- Butler Gratuity -->
          <div class="space-y-2">
            <p class="text-xs uppercase tracking-wider text-stone-400">{{ t('checkout.gratuityLabel') }}</p>
            <div class="grid grid-cols-4 gap-2">
              <button
                v-for="preset in tipPresets"
                :key="preset"
                type="button"
                class="rounded-xl border py-2 text-xs font-semibold transition-all"
                :class="
                  tipAmount === preset
                    ? 'border-[#D4AF37] bg-[#D4AF37]/20 text-[#F5D061]'
                    : 'border-white/10 bg-[#0A0A0A] text-stone-400 hover:border-amber-500/30'
                "
                @click="tipAmount = preset"
              >
                {{ preset === 0 ? t('checkout.gratuityNone') : formatMoney(preset) }}
              </button>
            </div>
          </div>

          <!-- Suite Check-In PIN Verification -->
          <div
            v-if="qrSessionStore.needsPinForOrder"
            class="space-y-2 rounded-xl border border-amber-500/30 bg-[#0A0A0A] p-4"
          >
            <label class="flex items-center justify-between text-xs font-semibold uppercase tracking-wider text-[#F5D061]">
              <span class="flex items-center gap-1.5">
                <KeyRound class="h-3.5 w-3.5" />
                {{ t('checkout.pinLabel') }}
              </span>
              <span v-if="qrSessionStore.demoPinHint" class="font-mono text-[11px] text-stone-400">
                Demo: {{ qrSessionStore.demoPinHint }}
              </span>
            </label>
            <input
              v-model="pinCode"
              type="password"
              inputmode="numeric"
              maxlength="10"
              :placeholder="t('checkout.pinPlaceholder')"
              class="w-full rounded-xl border border-amber-500/25 bg-[#121212] px-3.5 py-2.5 text-center font-mono text-base tracking-[0.35em] text-[#F5D061] placeholder:tracking-normal placeholder:text-xs placeholder:text-stone-500 focus:border-[#F5D061] focus:outline-none"
            />
            <p v-if="pinError" class="text-xs text-rose-400">{{ pinError }}</p>
            <p v-else class="text-[11px] text-stone-500">
              {{ t('checkout.pinHelper') }}
            </p>
          </div>

          <!-- Totals -->
          <div class="space-y-2 border-t border-white/10 pt-4 text-sm">
            <div class="flex justify-between text-stone-400">
              <span>{{ t('checkout.subtotal') }}</span>
              <span>{{ formatMoney(cartStore.subtotal) }}</span>
            </div>
            <div class="flex justify-between text-stone-400">
              <span>{{ t('checkout.serviceCharge') }}</span>
              <span>{{ formatMoney(serviceCharge) }}</span>
            </div>
            <div class="flex justify-between text-stone-400">
              <span>{{ t('checkout.tax') }}</span>
              <span>{{ formatMoney(taxAmount) }}</span>
            </div>
            <div v-if="tipAmount > 0" class="flex justify-between text-stone-400">
              <span>{{ t('checkout.gratuity') }}</span>
              <span>{{ formatMoney(tipAmount) }}</span>
            </div>
            <div class="flex justify-between border-t border-amber-500/20 pt-3 text-base font-semibold">
              <span class="text-stone-100">{{ t('checkout.totalAmount') }}</span>
              <span class="font-serif text-2xl luxury-gold-text">{{ formatMoney(grandTotal) }}</span>
            </div>
          </div>

          <GoldButton class="w-full py-3.5" :disabled="submitting" @click="submitOrder">
            <Loader2 v-if="submitting" class="h-4 w-4 animate-spin" />
            <ShieldCheck v-else class="h-4 w-4" />
            {{ t('checkout.confirmOrder') }}
          </GoldButton>
        </GlassCard>
      </div>
    </div>
  </div>
</template>
