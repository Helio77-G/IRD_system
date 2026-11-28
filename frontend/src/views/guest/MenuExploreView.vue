<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import {
  Clock,
  Crown,
  Flame,
  History,
  Loader2,
  Plus,
  RefreshCw,
  Search,
  ShoppingBag,
  Sparkles,
  Wine,
} from 'lucide-vue-next'
import { toast } from 'vue-sonner'
import GlassCard from '@/components/common/GlassCard.vue'
import GoldButton from '@/components/common/GoldButton.vue'
import ItemModifierModal from '@/components/guest/ItemModifierModal.vue'
import CartDrawer from '@/components/guest/CartDrawer.vue'
import { guestService } from '@/services/guestService'
import { useQrSessionStore } from '@/stores/qrSessionStore'
import { useCartStore } from '@/stores/cartStore'
import { useCurrency } from '@/composables/useCurrency'
import { useI18n } from '@/composables/useI18n'

const router = useRouter()
const qrSessionStore = useQrSessionStore()
const cartStore = useCartStore()
const { formatMoney } = useCurrency()
const { t, localized } = useI18n()

const loading = ref(true)
const categories = ref([])
const activeCategorySlug = ref('all')
const activeDietary = ref('all')
const searchQuery = ref('')

const selectedItem = ref(null)
const modifierModalOpen = ref(false)
const cartDrawerOpen = ref(false)

const dietaryOptions = computed(() => [
  { key: 'all', label: t('menu.dietaryAll') },
  { key: 'signature', label: t('menu.dietarySignature') },
  { key: 'gluten_free', label: t('menu.dietaryGlutenFree') },
  { key: 'vegetarian', label: t('menu.dietaryVegetarian') },
  { key: 'vegan', label: t('menu.dietaryVegan') },
])

const greetingTime = computed(() => {
  const hour = new Date().getHours()
  if (hour < 12) return t('menu.goodMorning')
  if (hour < 17) return t('menu.goodAfternoon')
  return t('menu.goodEvening')
})

const filteredCategories = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()

  return categories.value
    .filter((cat) => activeCategorySlug.value === 'all' || cat.slug === activeCategorySlug.value)
    .map((cat) => {
      const items = (cat.items || []).filter((item) => {
        const matchesDietary =
          activeDietary.value === 'all' || (item.dietary_tags || []).includes(activeDietary.value)
        const matchesSearch =
          !q ||
          item.name.toLowerCase().includes(q) ||
          (item.name_my || '').toLowerCase().includes(q) ||
          (item.short_description || '').toLowerCase().includes(q) ||
          (item.short_description_my || '').toLowerCase().includes(q)
        return matchesDietary && matchesSearch
      })
      return { ...cat, items }
    })
    .filter((cat) => cat.items.length > 0)
})

async function loadMenu() {
  loading.value = true
  try {
    const data = await guestService.getMenu()
    categories.value = data.categories || []
  } catch (err) {
    if (err.response?.status === 401 || err.response?.status === 403) {
      qrSessionStore.clearSession()
      toast.error(t('menu.sessionExpired'))
      router.replace({ name: 'guest.qrEntry' })
      return
    }
    toast.error(t('menu.loadError'))
  } finally {
    loading.value = false
  }
}

function openItemCustomization(item) {
  if (!item.is_available) return
  selectedItem.value = item
  modifierModalOpen.value = true
}

function handleAddToCart(cartLine) {
  cartStore.addItem(cartLine)
  modifierModalOpen.value = false
  toast.success(t('menu.addedToast', { name: localized(cartLine, 'name') }))
}

function switchSuite() {
  qrSessionStore.clearSession()
  cartStore.clearCart()
  router.push({ name: 'guest.qrEntry' })
}

onMounted(() => {
  loadMenu()
})
</script>

<template>
  <div class="space-y-8 pb-28">
    <!-- Personalized Suite Welcome Bar -->
    <GlassCard class="p-6 md:p-8">
      <div class="flex flex-col gap-5 md:flex-row md:items-center md:justify-between">
        <div class="space-y-2">
          <div class="flex flex-wrap items-center gap-2">
            <span class="rounded-full border border-amber-500/35 bg-[#D4AF37]/15 px-3 py-0.5 text-xs font-semibold text-[#F5D061]">
              {{ t('brand.suiteLabel', { room: qrSessionStore.room?.room_number }) }}
            </span>
            <span
              v-if="qrSessionStore.room?.is_vip"
              class="inline-flex items-center gap-1 rounded-full border border-amber-400/50 bg-amber-400/20 px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wider text-[#FAE29C]"
            >
              <Crown class="h-3 w-3" />
              {{ t('menu.vipPriority') }}
            </span>
            <span class="text-xs text-stone-400">
              {{ qrSessionStore.room?.room_type }}
            </span>
          </div>

          <h1 class="font-serif text-3xl font-semibold text-stone-100 md:text-4xl">
            {{ greetingTime }},
            <span class="luxury-gold-text">
              {{ qrSessionStore.guestName || t('menu.distinguishedGuest') }}
            </span>
          </h1>
          <p class="text-sm text-stone-400">
            {{ t('menu.suiteTagline', { room: qrSessionStore.room?.room_number }) }}
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
          <GoldButton variant="outline" @click="router.push({ name: 'guest.orders' })">
            <History class="h-4 w-4" />
            {{ t('menu.myOrders') }}
          </GoldButton>

          <button
            type="button"
            class="inline-flex items-center gap-1.5 rounded-xl border border-white/10 bg-white/5 px-3.5 py-2.5 text-xs text-stone-400 hover:border-amber-500/30 hover:text-stone-200"
            @click="switchSuite"
          >
            <RefreshCw class="h-3.5 w-3.5" />
            {{ t('menu.switchSuite') }}
          </button>
        </div>
      </div>
    </GlassCard>

    <!-- Search & Dietary Filter Bar -->
    <div class="space-y-4">
      <div class="relative">
        <Search class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-[#D4AF37]" />
        <input
          v-model="searchQuery"
          type="text"
          :placeholder="t('menu.searchPlaceholder')"
          class="w-full rounded-2xl border border-amber-500/20 bg-[#121212] py-3.5 pl-11 pr-4 text-sm text-stone-100 placeholder:text-stone-500 focus:border-[#D4AF37] focus:outline-none"
        />
      </div>

      <!-- Category Tabs -->
      <div class="flex gap-2 overflow-x-auto pb-1">
        <button
          type="button"
          class="shrink-0 rounded-full border px-4 py-2 text-xs font-medium tracking-wide transition-all"
          :class="
            activeCategorySlug === 'all'
              ? 'border-[#D4AF37] bg-[#D4AF37]/20 text-[#F5D061]'
              : 'border-white/10 bg-white/5 text-stone-400 hover:border-amber-500/30 hover:text-stone-200'
          "
          @click="activeCategorySlug = 'all'"
        >
          {{ t('menu.fullMenu') }}
        </button>

        <button
          v-for="cat in categories"
          :key="cat.id"
          type="button"
          class="shrink-0 rounded-full border px-4 py-2 text-xs font-medium tracking-wide transition-all"
          :class="
            activeCategorySlug === cat.slug
              ? 'border-[#D4AF37] bg-[#D4AF37]/20 text-[#F5D061]'
              : 'border-white/10 bg-white/5 text-stone-400 hover:border-amber-500/30 hover:text-stone-200'
          "
          @click="activeCategorySlug = cat.slug"
        >
          {{ localized(cat, 'name') }}
        </button>
      </div>

      <!-- Dietary Filter Pills -->
      <div class="flex flex-wrap gap-2">
        <button
          v-for="opt in dietaryOptions"
          :key="opt.key"
          type="button"
          class="rounded-lg border px-3 py-1 text-[11px] transition-all"
          :class="
            activeDietary === opt.key
              ? 'border-amber-500/50 bg-[#121212] text-[#F5D061]'
              : 'border-white/5 bg-white/[0.02] text-stone-500 hover:text-stone-300'
          "
          @click="activeDietary = opt.key"
        >
          {{ opt.label }}
        </button>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="flex items-center justify-center py-16 text-[#F5D061]">
      <Loader2 class="h-7 w-7 animate-spin" />
    </div>

    <!-- Menu Categories & Dishes -->
    <div v-else-if="filteredCategories.length" class="space-y-10">
      <section v-for="category in filteredCategories" :key="category.id" class="space-y-5">
        <div class="border-b border-amber-500/15 pb-3">
          <h2 class="font-serif text-2xl font-semibold text-stone-100 md:text-3xl">
            {{ localized(category, 'name') }}
          </h2>
          <p v-if="localized(category, 'description')" class="mt-1 text-sm text-stone-400">
            {{ localized(category, 'description') }}
          </p>
        </div>

        <div class="grid gap-5 md:grid-cols-2">
          <GlassCard
            v-for="item in category.items"
            :key="item.id"
            :padded="false"
            hoverable
            class="flex flex-col overflow-hidden cursor-pointer group"
            @click="openItemCustomization(item)"
          >
            <!-- Luxury Dish Image Banner -->
            <div v-if="item.image_url" class="relative h-44 w-full overflow-hidden bg-[#121212]">
              <img
                :src="item.image_url"
                :alt="localized(item, 'name')"
                loading="lazy"
                class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
              />
              <div class="absolute inset-0 bg-gradient-to-t from-[#0A0A0A] via-[#0A0A0A]/25 to-transparent" />

              <div class="absolute left-4 top-3 flex flex-wrap gap-1.5">
                <span
                  v-if="item.is_featured"
                  class="inline-flex items-center gap-1 rounded-full border border-amber-400/50 bg-[#0A0A0A]/80 px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-[#F5D061] backdrop-blur-sm"
                >
                  <Sparkles class="h-2.5 w-2.5" />
                  {{ t('menu.signatureBadge') }}
                </span>
                <span
                  v-if="item.is_alcoholic"
                  class="inline-flex items-center gap-1 rounded-full border border-purple-400/40 bg-[#0A0A0A]/80 px-2.5 py-0.5 text-[10px] text-purple-200 backdrop-blur-sm"
                >
                  <Wine class="h-2.5 w-2.5" />
                  {{ t('menu.cellarBadge') }}
                </span>
              </div>

              <span
                class="absolute bottom-3 right-4 rounded-xl border border-amber-500/35 bg-[#0A0A0A]/85 px-3 py-1 font-serif text-lg font-bold text-[#F5D061] backdrop-blur-sm"
              >
                {{ formatMoney(item.price, item.currency) }}
              </span>
            </div>

            <div class="flex flex-1 flex-col justify-between gap-4 p-5">
              <div class="space-y-2.5">
                <div class="flex items-start justify-between gap-4">
                  <h3 class="font-serif text-xl font-semibold text-stone-100">
                    {{ localized(item, 'name') }}
                  </h3>
                  <span v-if="!item.image_url" class="shrink-0 font-serif text-xl font-bold text-[#F5D061]">
                    {{ formatMoney(item.price, item.currency) }}
                  </span>
                </div>

                <p class="text-sm leading-relaxed text-stone-400">
                  {{ localized(item, 'short_description') }}
                </p>

                <div class="flex flex-wrap items-center gap-2 text-[11px] text-stone-400">
                  <span class="inline-flex items-center gap-1 rounded-md bg-[#0A0A0A] px-2 py-1">
                    <Clock class="h-3 w-3 text-[#D4AF37]" />
                    {{ item.preparation_time_minutes }} {{ t('menu.minUnit') }}
                  </span>
                  <span
                    v-if="item.calories"
                    class="inline-flex items-center gap-1 rounded-md bg-[#0A0A0A] px-2 py-1"
                  >
                    <Flame class="h-3 w-3 text-[#D4AF37]" />
                    {{ item.calories }} kcal
                  </span>
                  <span
                    v-for="tag in (item.dietary_tags || []).filter((tg) => tg !== 'signature')"
                    :key="tag"
                    class="rounded-md border border-white/10 bg-white/5 px-2 py-0.5 capitalize text-stone-300"
                  >
                    {{ tag.replace('_', ' ') }}
                  </span>
                </div>
              </div>

              <div class="flex items-center justify-between border-t border-white/5 pt-3">
                <span class="text-xs text-stone-500">
                  {{ item.modifier_groups?.length ? t('menu.customizableHint') : t('menu.preparedToOrder') }}
                </span>

                <button
                  type="button"
                  class="inline-flex items-center gap-1.5 rounded-xl border border-amber-500/40 bg-[#D4AF37]/15 px-3.5 py-1.5 text-xs font-semibold text-[#F5D061] transition-all hover:bg-[#D4AF37] hover:text-[#0A0A0A]"
                  @click.stop="openItemCustomization(item)"
                >
                  <Plus class="h-3.5 w-3.5" />
                  {{ item.modifier_groups?.length ? t('menu.customizeBtn') : t('menu.addBtn') }}
                </button>
              </div>
            </div>
          </GlassCard>
        </div>
      </section>
    </div>

    <GlassCard v-else class="py-12 text-center text-stone-400">
      {{ t('menu.emptyFilter') }}
    </GlassCard>

    <!-- Floating Champagne Gold Cart Bar -->
    <div
      v-if="cartStore.totalItems > 0"
      class="fixed bottom-5 left-1/2 z-40 w-[calc(100%-2rem)] max-w-2xl -translate-x-1/2"
    >
      <button
        type="button"
        class="luxury-gold-btn flex w-full items-center justify-between rounded-2xl px-6 py-4 shadow-gold-glow"
        @click="cartDrawerOpen = true"
      >
        <span class="flex items-center gap-3">
          <span class="flex h-7 w-7 items-center justify-center rounded-full bg-[#0A0A0A] text-xs font-bold text-[#F5D061]">
            {{ cartStore.totalItems }}
          </span>
          <span class="text-sm font-semibold">{{ t('menu.viewTray') }}</span>
        </span>
        <span class="flex items-center gap-2 font-serif text-lg font-bold">
          {{ formatMoney(cartStore.subtotal) }}
          <ShoppingBag class="h-4 w-4" />
        </span>
      </button>
    </div>

    <!-- Dish Customization Modal -->
    <ItemModifierModal
      :open="modifierModalOpen"
      :item="selectedItem"
      @close="modifierModalOpen = false"
      @add-to-cart="handleAddToCart"
    />

    <!-- Slide-over Cart Drawer -->
    <CartDrawer :open="cartDrawerOpen" @close="cartDrawerOpen = false" />
  </div>
</template>
