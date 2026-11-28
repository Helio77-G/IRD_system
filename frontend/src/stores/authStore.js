import { defineStore } from 'pinia'
import { computed, ref } from 'vue'

export const useAuthStore = defineStore(
  'auth',
  () => {
    const token = ref(localStorage.getItem('ird_staff_token') || null)
    const user = ref(null)

    const isAuthenticated = computed(() => Boolean(token.value))
    const roles = computed(() => user.value?.roles?.map((r) => r.name) || [])

    function setAuth(newToken, userData) {
      token.value = newToken
      user.value = userData
      localStorage.setItem('ird_staff_token', newToken)
    }

    function clearAuth() {
      token.value = null
      user.value = null
      localStorage.removeItem('ird_staff_token')
    }

    function hasRole(roleName) {
      return roles.value.includes(roleName)
    }

    return {
      token,
      user,
      isAuthenticated,
      roles,
      setAuth,
      clearAuth,
      hasRole,
    }
  },
  {
    persist: {
      paths: ['user'],
    },
  }
)
