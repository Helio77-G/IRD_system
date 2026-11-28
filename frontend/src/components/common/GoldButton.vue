<script setup>
defineProps({
  type: {
    type: String,
    default: 'button',
  },
  variant: {
    type: String,
    default: 'solid', // solid | outline
  },
  disabled: {
    type: Boolean,
    default: false,
  },
})
</script>

<template>
  <button
    :type="type"
    :disabled="disabled"
    class="inline-flex items-center justify-center gap-2 rounded-xl px-5 py-2.5 text-sm font-semibold tracking-wide transition-all duration-300"
    :class="
      variant === 'solid'
        ? 'luxury-gold-btn'
        : 'border border-amber-500/40 bg-white/5 text-[#F5D061] hover:bg-[#D4AF37]/15 hover:border-[#F5D061]'
    "
  >
    <slot />
  </button>
</template>
