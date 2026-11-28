import axios from 'axios'

const apiClient = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api/v1',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
  timeout: 15000,
})

// Attach Staff Sanctum Bearer Token and/or Guest Room Token & Room Number headers automatically
apiClient.interceptors.request.use((config) => {
  const staffToken = localStorage.getItem('ird_staff_token')
  const roomToken = localStorage.getItem('ird_qr_session_token')
  const roomNumber = localStorage.getItem('ird_room_number')

  if (staffToken) {
    config.headers.Authorization = `Bearer ${staffToken}`
  }

  if (roomToken) {
    config.headers['X-Room-Token'] = roomToken
    config.headers['X-QR-Session-Token'] = roomToken
  }

  if (roomNumber) {
    config.headers['X-Room-Number'] = roomNumber
  }

  return config
})

apiClient.interceptors.response.use(
  (response) => response,
  (error) => {
    const status = error.response?.status

    if (status === 401 && window.location.pathname.startsWith('/admin')) {
      localStorage.removeItem('ird_staff_token')
    }

    return Promise.reject(error)
  }
)

export default apiClient
