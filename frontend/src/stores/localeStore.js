import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { messages } from '@/locales/messages'

export const useLocaleStore = defineStore(
  'locale',
  () => {
    const locale = ref('en')
    const hasChosenLanguage = ref(false)

    const isBurmese = computed(() => locale.value === 'my')

    function setLocale(lang) {
      const normalized = lang === 'my' ? 'my' : 'en'
      locale.value = normalized
      hasChosenLanguage.value = true
      document.documentElement.lang = normalized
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
      setLocale,
      resetChoice,
      t,
      localized,
    }
  },
  {
    persist: true,
  }
)
