<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { ArrowLeft, ArrowRight, Loader2, Receipt } from 'lucide-vue-next'
import GlassCard from '@/components/common/GlassCard.vue'
import GoldButton from '@/components/common/GoldButton.vue'
import { guestService } from '@/services/guestService'
import { useQrSessionStore } from '@/stores/qrSessionStore'
import { useCurrency } from '@/composables/useCurrency'

const router = useRouter()
const qrSessionStore = useQrSessionStore()
const { formatMoney } = useCurrency()

const orders = ref([])
const loading = ref(true)

onMounted(async () => {
  try {
    orders.value = await guestService.getOrders()
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div class="space-y-6">
    <button
      type="button"
      class="inline-flex items-center gap-2 text-xs uppercase tracking-widest text-stone-400 hover:text-[#F5D061]"
      @click="router.push({ name: 'guest.menu' })"
    >
      <ArrowLeft class="h-4 w-4" />
      Back to Menu
    </button>

    <div class="flex items-center justify-between">
      <div>
        <h1 class="font-serif text-3xl font-semibold text-stone-100">
          Suite {{ qrSessionStore.room?.room_number }} Order History
        </h1>
        <p class="text-sm text-stone-400">Track active and previous in-suite culinary requests.</p>
      </div>
    </div>

    <div v-if="loading" class="flex items-center justify-center py-12 text-[#F5D061]">
      <Loader2 class="h-6 w-6 animate-spin" />
    </div>

    <GlassCard v-else-if="!orders.length" class="py-12 text-center space-y-4">
      <Receipt class="mx-auto h-10 w-10 text-amber-500/35" />
      <p class="font-serif text-2xl text-stone-200">No suite orders placed yet</p>
      <GoldButton @click="router.push({ name: 'guest.menu' })">Browse Culinary Menu</GoldButton>
    </GlassCard>

    <div v-else class="space-y-4">
      <GlassCard
        v-for="order in orders"
        :key="order.uuid"
        hoverable
        class="flex flex-col justify-between gap-4 cursor-pointer sm:flex-row sm:items-center"
        @click="router.push({ name: 'guest.orderTrack', params: { uuid: order.uuid } })"
      >
        <div class="space-y-1">
          <div class="flex items-center gap-2.5">
            <span class="font-serif text-xl font-semibold text-[#F5D061]">
              {{ order.order_number }}
            </span>
            <span class="rounded-full border border-amber-500/30 bg-[#D4AF37]/15 px-2.5 py-0.5 text-[11px] uppercase tracking-wider text-[#F5D061]">
              {{ order.status.replaceAll('_', ' ') }}
            </span>
          </div>
          <p class="text-xs text-stone-400">
            {{ order.items?.length || 0 }} dish(es) ·
            {{ new Date(order.created_at).toLocaleString() }}
          </p>
        </div>

        <div class="flex items-center gap-4">
          <span class="font-serif text-xl font-bold text-stone-100">
            {{ formatMoney(order.total_amount, order.currency) }}
          </span>
          <ArrowRight class="h-4 w-4 text-[#D4AF37]" />
        </div>
      </GlassCard>
    </div>
  </div>
</template>
