import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { messages } from '@/locales/messages'

let toastTimer = null

export const useLocaleStore = defineStore(
  'locale',
  () => {
    const locale = ref('en')
    const hasChosenLanguage = ref(false)
    const toastVisible = ref(false)
    const toastMessage = ref('')

    const isBurmese = computed(() => locale.value === 'my')

    function setLocale(lang) {
      const normalized = lang === 'my' ? 'my' : 'en'
      locale.value = normalized
      hasChosenLanguage.value = true
      document.documentElement.lang = normalized
    }

    function showNavbarToast(message, durationMs = 1600) {
      if (toastTimer) {
        clearTimeout(toastTimer)
      }
      toastMessage.value = message
      toastVisible.value = true

      toastTimer = setTimeout(() => {
        toastVisible.value = false
        toastTimer = null
      }, durationMs)
    }

    function resetChoice() {
      hasChosenLanguage.value = false
    }

    function t(path, params = {}) {
      const dict = messages[locale.value] || messages.en
      const value = path.split('.').reduce((acc, part) => acc?.[part], dict)
      const fallback = path.split('.').reduce((acc, part) => acc?.[part], messages.en)
      let resolved = typeof value === 'string' ? value : typeof fallback === 'string' ? fallback : path

      for (const [key, val] of Object.entries(params)) {
        resolved = resolved.replaceAll(`{${key}}`, String(val ?? ''))
      }

      return resolved
    }

    function localized(record, field) {
      if (!record) return ''
      if (locale.value === 'my' && record[`${field}_my`]) {
        return record[`${field}_my`]
      }
      return record[field] || ''
    }

    return {
      locale,
      hasChosenLanguage,
      isBurmese,
      toastVisible,
      toastMessage,
      setLocale,
      showNavbarToast,
      resetChoice,
      t,
      localized,
    }
  },
  {
    persist: {
      paths: ['locale', 'hasChosenLanguage'],
    },
  }
)
