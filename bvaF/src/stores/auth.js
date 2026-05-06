import { defineStore } from 'pinia'
import api from '@/services/api'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    token: localStorage.getItem('bvab_token'),
    role: localStorage.getItem('bvab_role'),
  }),
  getters: {
    isAuthenticated: (state) => !!state.token,
  },
  actions: {
    async login(payload) {
      const { data } = await api.post('/auth/login', payload)
      this.user = data.user
      this.token = data.token
      this.role = data.user.role
      localStorage.setItem('bvab_token', data.token)
      localStorage.setItem('bvab_role', data.user.role)
    },
    async me() {
      if (!this.token) return
      try {
        const { data } = await api.get('/auth/me')
        this.user = data
        this.role = data.role
      } catch (error) {
        console.error('Failed to fetch user data:', error)
        // Clear invalid token
        this.token = null
        this.user = null
        this.role = null
        localStorage.removeItem('bvab_token')
        localStorage.removeItem('bvab_role')
      }
    },
    async logout() {
      try {
        await api.post('/auth/logout')
      } catch {
        // ignore
      }
      this.user = null
      this.token = null
      this.role = null
      localStorage.removeItem('bvab_token')
      localStorage.removeItem('bvab_role')
    },
  },
})
