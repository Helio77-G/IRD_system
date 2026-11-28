import { defineStore } from 'pinia'
import { computed, ref } from 'vue'

export const useQrSessionStore = defineStore(
  'qrSession',
  () => {
    const sessionToken = ref(localStorage.getItem('ird_qr_session_token') || null)
    const room = ref(null)
    const guestName = ref(null)
    const pinVerified = ref(false)
    const demoPinHint = ref(null)
    const expiresAt = ref(null)

    const hasActiveSession = computed(() => {
      if (!sessionToken.value || !expiresAt.value) return false
      return new Date(expiresAt.value) > new Date()
    })

    const needsPinForOrder = computed(() => {
      return Boolean(room.value?.pin_required) && !pinVerified.value
    })

    function setSession(payload, optionalPinHint = null) {
      sessionToken.value = payload.session_token
      room.value = payload.room || null
      guestName.value = payload.guest_name || payload.room?.current_guest_name || null
      pinVerified.value = Boolean(payload.pin_verified)
      expiresAt.value = payload.expires_at || null
      if (optionalPinHint !== null) {
        demoPinHint.value = optionalPinHint
      }
      localStorage.setItem('ird_qr_session_token', payload.session_token)
      if (payload.room?.room_number) {
        localStorage.setItem('ird_room_number', payload.room.room_number)
      }
    }

    function markPinVerified() {
      pinVerified.value = true
    }

    function clearSession() {
      sessionToken.value = null
      room.value = null
      guestName.value = null
      pinVerified.value = false
      demoPinHint.value = null
      expiresAt.value = null
      localStorage.removeItem('ird_qr_session_token')
      localStorage.removeItem('ird_room_number')
    }

    return {
      sessionToken,
      room,
      guestName,
      pinVerified,
      demoPinHint,
      expiresAt,
      hasActiveSession,
      needsPinForOrder,
      setSession,
      markPinVerified,
      clearSession,
    }
  },
  {
    persist: true,
  }
)
