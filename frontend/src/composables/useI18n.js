import { storeToRefs } from 'pinia'
import { useLocaleStore } from '@/stores/localeStore'
import { useQrSessionStore } from '@/stores/qrSessionStore'
import { guestService } from '@/services/guestService'

export function useI18n() {
  const localeStore = useLocaleStore()
  const qrSessionStore = useQrSessionStore()
  const { locale, isBurmese, hasChosenLanguage } = storeToRefs(localeStore)

  function changeLanguage(lang) {
    // Instant optimistic language switch (0ms UI transition)
    localeStore.setLocale(lang)

    // Sync guest preference to Laravel backend asynchronously in the background
    if (qrSessionStore.hasActiveSession) {
      guestService.updateLanguage(lang).catch(() => {
        // Non-blocking background sync
      })
    }
  }

  return {
    locale,
    isBurmese,
    hasChosenLanguage,
    t: localeStore.t,
    localized: localeStore.localized,
    changeLanguage,
  }
}
