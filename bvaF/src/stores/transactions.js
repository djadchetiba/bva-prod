import { defineStore } from 'pinia'
import api from '@/services/api'

export const useTransactionsStore = defineStore('transactions', {
  state: () => ({
    transactions: [],
    filters: {},
  }),
  actions: {
    async fetchTransactions(params = {}) {
      this.filters = { ...this.filters, ...params }
      const { data } = await api.get('/transactions', { params: this.filters })
      this.transactions = data.data || data
    },
    async createTransaction(payload) {
      const { data } = await api.post('/transactions', payload)
      this.transactions.unshift(data)
      return data
    },
  },
})
