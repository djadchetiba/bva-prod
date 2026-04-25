import { defineStore } from 'pinia'
import api from '@/services/api'

export const useServicesStore = defineStore('services', {
  state: () => ({
    services: [],
  }),
  actions: {
    async fetchServices() {
      const { data } = await api.get('/services')
      this.services = data
    },
  },
})
