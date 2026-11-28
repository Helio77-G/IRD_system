<script setup>
import { Toaster } from 'vue-sonner'

const toastOptions = {
  duration: 1800,
  style: {
    background: 'rgba(18, 18, 18, 0.92)',
    border: '1px solid rgba(212, 175, 55, 0.35)',
    color: '#F5F5F4',
    backdropFilter: 'blur(12px)',
    borderRadius: '14px',
  },
}
</script>

<template>
  <Toaster
    theme="dark"
    position="top-right"
    :duration="1800"
    :visible-toasts="2"
    :toast-options="toastOptions"
  />
  <RouterView />
</template>
