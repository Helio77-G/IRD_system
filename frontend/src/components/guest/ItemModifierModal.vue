<script setup>
import { computed, ref, watch } from 'vue'
import { AlertTriangle, Check, Clock, Minus, Plus, Sparkles, X } from 'lucide-vue-next'
import GoldButton from '@/components/common/GoldButton.vue'
import { useCurrency } from '@/composables/useCurrency'
import { useI18n } from '@/composables/useI18n'

const props = defineProps({
  item: {
    type: Object,
    default: null,
  },
  open: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['close', 'add-to-cart'])

const { formatMoney } = useCurrency()
const { t, localized } = useI18n()

const quantity = ref(1)
const specialNotes = ref('')
const selections = ref({})

watch(
  () => props.item,
  (newItem) => {
    quantity.value = 1
    specialNotes.value = ''
    const initial = {}

    if (newItem?.modifier_groups?.length) {
      for (const group of newItem.modifier_groups) {
        if (group.multiple) {
          initial[group.name] = []
        } else {
          initial[group.name] = group.required && group.options?.length ? group.options[0].label : ''
        }
      }
    }

    selections.value = initial
  },
  { immediate: true }
)

function toggleMultiOption(groupName, optionLabel) {
  const current = selections.value[groupName] || []
  if (current.includes(optionLabel)) {
    selections.value[groupName] = current.filter((label) => label !== optionLabel)
  } else {
    selections.value[groupName] = [...current, optionLabel]
  }
}

const selectedModifiersList = computed(() => {
  if (!props.item?.modifier_groups?.length) return []
  const list = []

  for (const group of props.item.modifier_groups) {
    const chosen = selections.value[group.name]
    if (group.multiple && Array.isArray(chosen)) {
      for (const label of chosen) {
        const opt = group.options.find((o) => o.label === label)
        if (opt) {
          list.push({ group: group.name, option: opt.label, price: Number(opt.price || 0) })
        }
      }
    } else if (!group.multiple && chosen) {
      const opt = group.options.find((o) => o.label === chosen)
      if (opt) {
        list.push({ group: group.name, option: opt.label, price: Number(opt.price || 0) })
      }
    }
  }

  return list
})

const unitWithModifiers = computed(() => {
  const base = Number(props.item?.price || 0)
  const modSum = selectedModifiersList.value.reduce((sum, m) => sum + Number(m.price || 0), 0)
  return base + modSum
})

const lineTotal = computed(() => unitWithModifiers.value * quantity.value)

function handleAdd() {
  if (!props.item) return

  emit('add-to-cart', {
    menuItemId: props.item.id,
    name: props.item.name,
    name_my: props.item.name_my || props.item.name,
    unitPrice: Number(props.item.price),
    quantity: quantity.value,
    selectedModifiers: selectedModifiersList.value,
    specialNotes: specialNotes.value.trim(),
    kitchenStation: props.item.kitchen_station,
  })
}
</script>

<template>
  <Teleport to="body">
    <div
      v-if="open && item"
      class="fixed inset-0 z-50 flex items-end justify-center bg-black/80 backdrop-blur-sm p-0 sm:items-center sm:p-4"
      @click.self="emit('close')"
    >
      <div
        class="relative flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-t-3xl border border-amber-500/25 bg-[#121212] shadow-gold-glow sm:rounded-3xl"
      >
        <!-- Header -->
        <div class="flex items-start justify-between gap-4 border-b border-amber-500/15 bg-[#0A0A0A]/80 px-6 py-5">
          <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
              <span
                v-if="item.is_featured"
                class="inline-flex items-center gap-1 rounded-full border border-amber-500/35 bg-[#D4AF37]/15 px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-widest text-[#F5D061]"
              >
                <Sparkles class="h-3 w-3" />
                {{ t('modifierModal.signature') }}
              </span>
              <span class="inline-flex items-center gap-1 text-xs text-stone-400">
                <Clock class="h-3.5 w-3.5 text-[#D4AF37]" />
                ~{{ item.preparation_time_minutes }} {{ t('menu.minUnit') }}
              </span>
            </div>
            <h3 class="font-serif text-2xl font-semibold text-stone-100">
              {{ localized(item, 'name') }}
            </h3>
            <p class="text-sm font-medium text-[#F5D061]">
              {{ formatMoney(item.price, item.currency) }}
            </p>
          </div>

          <button
            type="button"
            class="rounded-full border border-amber-500/20 bg-white/5 p-2 text-stone-400 hover:border-amber-500/50 hover:text-stone-100"
            @click="emit('close')"
          >
            <X class="h-4 w-4" />
          </button>
        </div>

        <!-- Scrollable Body -->
        <div class="flex-1 space-y-6 overflow-y-auto px-6 py-5">
          <p class="text-sm leading-relaxed text-stone-300">
            {{ localized(item, 'description') || localized(item, 'short_description') }}
          </p>

          <!-- Allergens notice -->
          <div
            v-if="item.allergens?.length"
            class="flex items-start gap-2.5 rounded-xl border border-amber-500/20 bg-amber-500/5 px-3.5 py-2.5 text-xs text-amber-200/90"
          >
            <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0 text-[#F5D061]" />
            <span>
              <strong class="text-[#F5D061]">{{ t('modifierModal.allergens') }}:</strong>
              {{ item.allergens.join(', ') }}
            </span>
          </div>

          <!-- Modifier Groups -->
          <div
            v-for="group in item.modifier_groups || []"
            :key="group.name"
            class="space-y-3"
          >
            <div class="flex items-center justify-between">
              <h4 class="text-sm font-semibold tracking-wide text-stone-100">
                {{ group.name }}
              </h4>
              <span
                class="rounded-full px-2.5 py-0.5 text-[10px] uppercase tracking-wider"
                :class="
                  group.required
                    ? 'border border-amber-500/35 bg-[#D4AF37]/15 text-[#F5D061]'
                    : 'border border-white/10 bg-white/5 text-stone-400'
                "
              >
                {{ group.required ? t('modifierModal.required') : t('modifierModal.optional') }}
              </span>
            </div>

            <div class="space-y-2">
              <button
                v-for="opt in group.options"
                :key="opt.label"
                type="button"
                class="flex w-full items-center justify-between rounded-xl border px-4 py-3 text-left text-sm transition-all"
                :class="
                  (group.multiple
                    ? (selections[group.name] || []).includes(opt.label)
                    : selections[group.name] === opt.label)
                    ? 'border-[#D4AF37] bg-[#D4AF37]/10 text-stone-100'
                    : 'border-white/10 bg-white/[0.03] text-stone-300 hover:border-amber-500/30'
                "
                @click="
                  group.multiple
                    ? toggleMultiOption(group.name, opt.label)
                    : (selections[group.name] = opt.label)
                "
              >
                <span class="flex items-center gap-3">
                  <span
                    class="flex h-4 w-4 items-center justify-center border"
                    :class="[
                      group.multiple ? 'rounded' : 'rounded-full',
                      (group.multiple
                        ? (selections[group.name] || []).includes(opt.label)
                        : selections[group.name] === opt.label)
                        ? 'border-[#F5D061] bg-[#D4AF37] text-[#0A0A0A]'
                        : 'border-stone-500',
                    ]"
                  >
                    <Check
                      v-if="
                        group.multiple
                          ? (selections[group.name] || []).includes(opt.label)
                          : selections[group.name] === opt.label
                      "
                      class="h-3 w-3 stroke-[3]"
                    />
                  </span>
                  <span>{{ opt.label }}</span>
                </span>

                <span v-if="Number(opt.price) > 0" class="text-xs font-medium text-[#F5D061]">
                  +{{ formatMoney(opt.price, item.currency) }}
                </span>
              </button>
            </div>
          </div>

          <!-- Per-dish Special Notes -->
          <div class="space-y-2">
            <label class="block text-xs font-medium uppercase tracking-wider text-stone-400">
              {{ t('modifierModal.notesLabel') }}
            </label>
            <textarea
              v-model="specialNotes"
              rows="2"
              maxlength="300"
              :placeholder="t('modifierModal.notesPlaceholder')"
              class="w-full rounded-xl border border-amber-500/20 bg-[#0A0A0A] px-3.5 py-2.5 text-sm text-stone-100 placeholder:text-stone-600 focus:border-[#D4AF37] focus:outline-none"
            />
          </div>
        </div>

        <!-- Sticky Footer -->
        <div class="flex items-center justify-between gap-4 border-t border-amber-500/15 bg-[#0A0A0A]/90 px-6 py-4">
          <div class="flex items-center gap-2 rounded-xl border border-amber-500/25 bg-white/5 px-2 py-1.5">
            <button
              type="button"
              class="rounded-lg p-1.5 text-stone-300 hover:bg-white/10 hover:text-[#F5D061]"
              @click="quantity = Math.max(1, quantity - 1)"
            >
              <Minus class="h-4 w-4" />
            </button>
            <span class="w-7 text-center text-sm font-semibold text-stone-100">
              {{ quantity }}
            </span>
            <button
              type="button"
              class="rounded-lg p-1.5 text-stone-300 hover:bg-white/10 hover:text-[#F5D061]"
              @click="quantity = Math.min(20, quantity + 1)"
            >
              <Plus class="h-4 w-4" />
            </button>
          </div>

          <GoldButton class="flex-1 py-3" @click="handleAdd">
            {{ t('modifierModal.addToOrder') }} · {{ formatMoney(lineTotal, item.currency) }}
          </GoldButton>
        </div>
      </div>
    </div>
  </Teleport>
</template>
