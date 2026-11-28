<script setup>
import { useRouter } from 'vue-router'
import GlassCard from '@/components/common/GlassCard.vue'
import GoldButton from '@/components/common/GoldButton.vue'

const router = useRouter()
</script>

<template>
  <div class="flex min-h-screen items-center justify-center bg-[#0A0A0A] px-6">
    <GlassCard class="max-w-md text-center space-y-5">
      <p class="font-serif text-6xl font-bold luxury-gold-text">404</p>
      <h1 class="font-serif text-2xl text-stone-100">Suite Page Not Found</h1>
      <p class="text-sm text-stone-400">
        The dining link you requested is unavailable. Please return to the portal or scan your in-room QR stand again.
      </p>
      <GoldButton @click="router.push('/')">Return to Portal</GoldButton>
    </GlassCard>
  </div>
</template>
