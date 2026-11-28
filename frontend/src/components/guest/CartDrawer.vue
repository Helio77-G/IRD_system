<script setup>
import { useRouter } from 'vue-router'
import { Minus, Plus, ShoppingBag, Trash2, X } from 'lucide-vue-next'
import GoldButton from '@/components/common/GoldButton.vue'
import { useCartStore } from '@/stores/cartStore'
import { useCurrency } from '@/composables/useCurrency'
import { useI18n } from '@/composables/useI18n'

defineProps({
  open: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['close'])

const router = useRouter()
const cartStore = useCartStore()
const { formatMoney } = useCurrency()
const { t, localized } = useI18n()

function lineItemTotal(entry) {
  const modPrice = (entry.selectedModifiers || []).reduce(
    (sum, mod) => sum + Number(mod.price || 0),
    0
  )
  return (Number(entry.unitPrice) + modPrice) * entry.quantity
}

function goToCheckout() {
  emit('close')
  router.push({ name: 'guest.checkout' })
}
</script>

<template>
  <Teleport to="body">
    <div
      v-if="open"
      class="fixed inset-0 z-50 flex justify-end bg-black/75 backdrop-blur-sm"
      @click.self="emit('close')"
    >
      <aside class="flex h-full w-full max-w-md flex-col border-l border-amber-500/20 bg-[#121212] shadow-gold-glow">
        <div class="flex items-center justify-between border-b border-amber-500/15 bg-[#0A0A0A] px-6 py-5">
          <div class="flex items-center gap-3">
            <ShoppingBag class="h-5 w-5 text-[#D4AF37]" />
            <div>
              <h3 class="font-serif text-xl font-semibold text-stone-100">{{ t('cart.title') }}</h3>
              <p class="text-xs text-stone-400">{{ t('cart.itemCount', { count: cartStore.totalItems }) }}</p>
            </div>
          </div>

          <button
            type="button"
            class="rounded-full border border-amber-500/20 bg-white/5 p-2 text-stone-400 hover:text-stone-100"
            @click="emit('close')"
          >
            <X class="h-4 w-4" />
          </button>
        </div>

        <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
          <div
            v-if="!cartStore.items.length"
            class="flex h-full flex-col items-center justify-center text-center text-stone-400"
          >
            <ShoppingBag class="mb-3 h-10 w-10 text-amber-500/30" />
            <p class="font-serif text-xl text-stone-200">{{ t('cart.emptyTitle') }}</p>
            <p class="mt-1 text-xs">{{ t('cart.emptyDesc') }}</p>
          </div>

          <div
            v-for="entry in cartStore.items"
            :key="entry.signature"
            class="rounded-2xl border border-amber-500/15 bg-white/[0.03] p-4 space-y-3"
          >
            <div class="flex items-start justify-between gap-3">
              <div>
                <p class="font-serif text-lg font-semibold text-stone-100">
                  {{ localized(entry, 'name') }}
                </p>
                <ul v-if="entry.selectedModifiers?.length" class="mt-1 space-y-0.5 text-xs text-stone-400">
                  <li v-for="mod in entry.selectedModifiers" :key="`${mod.group}-${mod.option}`">
                    • {{ mod.option }}
                    <span v-if="Number(mod.price) > 0" class="text-[#F5D061]">
                      (+{{ formatMoney(mod.price) }})
                    </span>
                  </li>
                </ul>
                <p v-if="entry.specialNotes" class="mt-1.5 text-xs italic text-amber-200/80">
                  “{{ entry.specialNotes }}”
                </p>
              </div>

              <button
                type="button"
                class="text-stone-500 hover:text-rose-400"
                @click="cartStore.removeItem(entry.signature)"
              >
                <Trash2 class="h-4 w-4" />
              </button>
            </div>

            <div class="flex items-center justify-between pt-1">
              <div class="flex items-center gap-2 rounded-lg border border-amber-500/20 bg-[#0A0A0A] px-2 py-1">
                <button
                  type="button"
                  class="text-stone-300 hover:text-[#F5D061]"
                  @click="cartStore.updateQuantity(entry.signature, entry.quantity - 1)"
                >
                  <Minus class="h-3.5 w-3.5" />
                </button>
                <span class="w-6 text-center text-xs font-semibold text-stone-100">
                  {{ entry.quantity }}
                </span>
                <button
                  type="button"
                  class="text-stone-300 hover:text-[#F5D061]"
                  @click="cartStore.updateQuantity(entry.signature, entry.quantity + 1)"
                >
                  <Plus class="h-3.5 w-3.5" />
                </button>
              </div>

              <span class="text-sm font-semibold text-[#F5D061]">
                {{ formatMoney(lineItemTotal(entry)) }}
              </span>
            </div>
          </div>
        </div>

        <div
          v-if="cartStore.items.length"
          class="space-y-4 border-t border-amber-500/15 bg-[#0A0A0A] px-6 py-5"
        >
          <div class="flex items-center justify-between text-sm">
            <span class="text-stone-400">{{ t('cart.estimatedSubtotal') }}</span>
            <span class="font-serif text-xl font-semibold text-[#F5D061]">
              {{ formatMoney(cartStore.subtotal) }}
            </span>
          </div>
          <p class="text-[11px] text-stone-500">
            {{ t('cart.taxNotice') }}
          </p>
          <GoldButton class="w-full py-3" @click="goToCheckout">
            {{ t('cart.proceedCheckout') }}
          </GoldButton>
        </div>
      </aside>
    </div>
  </Teleport>
</template>
