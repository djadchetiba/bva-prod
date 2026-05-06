import { defineStore } from 'pinia'
import api from '@/services/api'

export const useTransactionsStore = defineStore('transactions', {
  state: () => ({
    transactions: [],
    filters: {},
    currentPage: 1,
    lastPage: 1,
    total: 0,
    perPage: 10,
  }),
  actions: {
    async fetchTransactions(params = {}) {
      this.filters = { ...this.filters, ...params }
      const { data } = await api.get('/transactions', { params: this.filters })
      this.transactions = data.data || data
      if (data.current_page !== undefined) {
        this.currentPage = data.current_page
        this.lastPage = data.last_page
        this.total = data.total
        this.perPage = data.per_page
      }
    },
    async createTransaction(payload) {
      const { data } = await api.post('/transactions', payload)
      this.transactions.unshift(data)
      return data
    },
    async confirmTransaction(id) {
      const { data } = await api.patch(`/transactions/${id}/confirm`)
      const idx = this.transactions.findIndex(t => t.id === id)
      if (idx !== -1) this.transactions[idx] = data
      return data
    },
    async rejectTransaction(id) {
      await api.delete(`/transactions/${id}/reject`)
      this.transactions = this.transactions.filter(t => t.id !== id)
    },
  },
})
