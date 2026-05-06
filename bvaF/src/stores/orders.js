import { defineStore } from 'pinia'
import api from '@/services/api'

export const useOrdersStore = defineStore('orders', {
  state: () => ({
    orders: [],
    currentOrder: null,
    currentPage: 1,
    lastPage: 1,
    total: 0,
    perPage: 10,
  }),
  actions: {
    async fetchOrders(params = {}) {
      const { data } = await api.get('/orders', { params })
      this.orders = data.data || data
      if (data.current_page !== undefined) {
        this.currentPage = data.current_page
        this.lastPage = data.last_page
        this.total = data.total
        this.perPage = data.per_page
      }
    },
    async fetchOrder(id) {
      const { data } = await api.get(`/orders/${id}`)
      this.currentOrder = data
    },
    async createOrder(payload) {
      const { data } = await api.post('/orders', payload)
      this.orders.unshift(data)
      return data
    },
    async updateOrder(id, payload) {
      const { data } = await api.put(`/orders/${id}`, payload)
      this.currentOrder = data
      const idx = this.orders.findIndex(o => o.id === id)
      if (idx !== -1) this.orders[idx] = data
      return data
    },
    async deleteOrder(id) {
      await api.delete(`/orders/${id}`)
      this.orders = this.orders.filter(o => o.id !== id)
    },
  },
})

