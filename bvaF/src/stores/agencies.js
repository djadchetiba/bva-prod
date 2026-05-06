import { defineStore } from 'pinia'
import api from '@/services/api'

export const useAgenciesStore = defineStore('agencies', {
  state: () => ({
    agencies: [],
  }),
  actions: {
    async fetchAgencies() {
      const { data } = await api.get('/agencies')
      this.agencies = data
    },
  },
})
