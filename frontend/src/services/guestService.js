import apiClient from './apiClient'

export const guestService = {
  async getDemoRooms() {
    const { data } = await apiClient.get('/guest/demo-rooms')
    return data.rooms || []
  },

  async startQrSession(qrSecretToken, extra = {}) {
    const { data } = await apiClient.post('/guest/sessions/start', {
      qr_secret_token: qrSecretToken,
      ...extra,
    })
    return data
  },

  async getCurrentSession() {
    const { data } = await apiClient.get('/guest/session')
    return data.session
  },

  async updateLanguage(language) {
    const { data } = await apiClient.patch('/guest/session/language', { language })
    return data.session
  },

  async getMenu() {
    const { data } = await apiClient.get('/guest/menu')
    return data
  },

  async getOrders() {
    const { data } = await apiClient.get('/guest/orders')
    return data.orders || []
  },

  async placeOrder(payload) {
    const { data } = await apiClient.post('/guest/orders', payload)
    return data
  },

  async getOrder(uuid) {
    const { data } = await apiClient.get(`/guest/orders/${uuid}`)
    return data.order
  },

  async requestTrayPickup(uuid) {
    const { data } = await apiClient.post(`/guest/orders/${uuid}/tray-pickup`)
    return data
  },

  async cancelOrder(uuid, reason = 'Cancelled by guest') {
    const { data } = await apiClient.post(`/guest/orders/${uuid}/cancel`, { reason })
    return data
  },
}
