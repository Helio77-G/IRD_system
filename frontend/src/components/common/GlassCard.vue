<script setup>
defineProps({
  padded: {
    type: Boolean,
    default: true,
  },
  hoverable: {
    type: Boolean,
    default: false,
  },
})
</script>

<template>
  <div
    class="bg-white/5 backdrop-blur-md border border-amber-500/20 rounded-2xl transition-all duration-300"
    :class="[
      padded ? 'p-6' : '',
      hoverable ? 'hover:border-[#D4AF37]/50 hover:bg-white/[0.07] hover:shadow-gold-soft' : '',
    ]"
  >
    <slot />
  </div>
</template>
