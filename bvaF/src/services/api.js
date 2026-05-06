import axios from 'axios'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api',
  timeout: 10000, // 10 seconds timeout
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('bvab_token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
    // Fallback: pass token as query param since nginx strips Authorization header
    config.params = config.params || {}
    config.params._token = token
  }
  config.headers['X-Requested-With'] = 'XMLHttpRequest'
  return config
})

export default api