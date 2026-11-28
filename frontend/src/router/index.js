import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/authStore'
import { useQrSessionStore } from '@/stores/qrSessionStore'

const routes = [
  {
    path: '/',
    component: () => import('@/layouts/GuestLuxuryLayout.vue'),
    children: [
      {
        path: '',
        name: 'portal.welcome',
        component: () => import('@/views/guest/WelcomePortalView.vue'),
        meta: { title: 'In-Room Dining Portal' },
      },
      {
        path: 'dine',
        name: 'guest.qrEntry',
        component: () => import('@/views/guest/QrEntryView.vue'),
        meta: { title: 'Scan Suite QR' },
      },
      {
        path: 'dine/language',
        name: 'guest.languageSelect',
        component: () => import('@/views/guest/LanguageSelectView.vue'),
        meta: { title: 'Select Language', requiresQrSession: true },
      },
      {
        path: 'dine/menu',
        name: 'guest.menu',
        component: () => import('@/views/guest/MenuExploreView.vue'),
        meta: { title: 'Culinary Menu', requiresQrSession: true },
      },
      {
        path: 'dine/checkout',
        name: 'guest.checkout',
        component: () => import('@/views/guest/CheckoutView.vue'),
        meta: { title: 'Suite Checkout', requiresQrSession: true },
      },
      {
        path: 'dine/orders',
        name: 'guest.orders',
        component: () => import('@/views/guest/GuestOrderHistoryView.vue'),
        meta: { title: 'My Suite Orders', requiresQrSession: true },
      },
      {
        path: 'dine/orders/:uuid',
        name: 'guest.orderTrack',
        component: () => import('@/views/guest/LiveOrderTrackView.vue'),
        meta: { title: 'Live Order Tracker', requiresQrSession: true },
      },
      {
        path: 'dine/:qrToken',
        name: 'guest.qrScanToken',
        component: () => import('@/views/guest/QrEntryView.vue'),
        meta: { title: 'Authenticating Suite QR' },
      },
    ],
  },
  {
    path: '/:pathMatch(.*)*',
    name: 'error.notFound',
    component: () => import('@/views/errors/NotFoundView.vue'),
    meta: { title: 'Page Not Found' },
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior() {
    return { top: 0, behavior: 'smooth' }
  },
})

router.beforeEach((to) => {
  const authStore = useAuthStore()
  const qrSessionStore = useQrSessionStore()

  if (to.meta?.title) {
    document.title = `${to.meta.title} | The Aurelia Grand`
  }

  if (to.meta?.requiresStaffAuth && !authStore.isAuthenticated) {
    return { name: 'portal.welcome' }
  }

  if (to.meta?.requiresQrSession && !qrSessionStore.hasActiveSession) {
    return { name: 'guest.qrEntry' }
  }

  return true
})

export default router
