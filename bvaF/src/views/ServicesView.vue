<script setup>
import MainLayout from '@/components/layout/MainLayout.vue'
import { ref, onMounted, computed } from 'vue'
import api from '@/services/api'
import { useServicesStore } from '@/stores/services'

const servicesStore = useServicesStore()
const isModalOpen = ref(false)
const editingService = ref(null)
const error = ref('')
const modalForm = ref({ name: '', price: 0, is_favorite: false, status: 'active' })
const searchQuery = ref('')

onMounted(() => servicesStore.fetchServices())

const filteredServices = computed(() => {
  if (!searchQuery.value) return servicesStore.services
  const q = searchQuery.value.toLowerCase()
  return servicesStore.services.filter(s => 
    s.name.toLowerCase().includes(q) || 
    String(s.price).includes(q)
  )
})

const openModal = (service = null) => {
  editingService.value = service
  modalForm.value = service
    ? { name: service.name, price: service.price, is_favorite: service.is_favorite, status: service.status }
    : { name: '', price: 0, is_favorite: false, status: 'active' }
  error.value = ''
  isModalOpen.value = true
}

const submitService = async () => {
  try {
    error.value = ''
    if (editingService.value) {
      await api.put(`/services/${editingService.value.id}`, modalForm.value)
    } else {
      await api.post('/services', modalForm.value)
    }
    isModalOpen.value = false
    await servicesStore.fetchServices()
  } catch (err) {
    error.value = err?.response?.data?.message || 'Failed to save service.'
  }
}

const deleteService = async (service) => {
  if (!confirm(`Delete "${service.name}"?`)) return
  try {
    await api.delete(`/services/${service.id}`)
    await servicesStore.fetchServices()
  } catch (err) {
    alert('Failed to delete service.')
  }
}

const toggleFavorite = async (service) => {
  try {
    await api.patch(`/services/${service.id}/toggle-favorite`)
    service.is_favorite = !service.is_favorite
  } catch (err) {
    alert('Failed to toggle favorite.')
  }
}
</script>

<template>
  <MainLayout>
    <div class="space-y-6">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <h2 class="page-title">Services</h2>
          <p class="page-subtitle mt-1">Manage visa lines and their pricing.</p>
        </div>
        <div class="flex items-center gap-3">
          <div class="relative w-full sm:w-64">
            <input type="text" v-model="searchQuery" placeholder="Search services..." class="input-base h-9 text-sm px-3" />
          </div>
          <button @click="openModal()" class="btn-primary flex items-center">Add Service
          </button>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        <div v-for="service in filteredServices" :key="service.id" class="card-base group relative hover:border-[var(--color-primary)]/50 transition-all flex flex-col h-full">
          <div class="flex justify-between items-start mb-4">
            <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-blue-500/20 to-purple-500/20 flex items-center justify-center text-blue-400"></div>
            <button @click="toggleFavorite(service)" class="text-xs transition-colors" :class="service.is_favorite ? 'text-amber-400' : 'text-gray-500 hover:text-amber-400'">{{ service.is_favorite ? '★' : '☆' }}</button>
          </div>

          <h3 class="text-lg font-bold text-[var(--color-text-primary)] mb-1">{{ service.name }}</h3>
          <p class="text-2xl font-bold text-[var(--color-primary)] mb-4 flex-1">{{ Number(service.price).toLocaleString() }} DZD</p>

          <div class="flex items-center justify-between pt-4 border-t border-white/5">
            <span class="badge" :class="service.status === 'active' ? 'bg-green-500/10 text-green-400' : 'bg-gray-500/10 text-gray-400'">{{ service.status }}</span>
            <div class="flex gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
              <button @click="openModal(service)" class="p-1.5 text-xs text-gray-400 hover:text-white bg-white/5 hover:bg-white/10 rounded">Edit</button>
              <button @click="deleteService(service)" class="p-1.5 text-xs text-gray-400 hover:text-red-400 bg-white/5 hover:bg-red-400/10 rounded">Delete</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal -->
    <div v-if="isModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
      <div class="bg-[var(--color-surface)] border border-white/10 rounded-lg w-full max-w-md shadow-2xl">
        <div class="p-6 border-b border-white/5 flex justify-between items-center">
          <h3 class="text-lg font-bold text-[var(--color-text-primary)]">{{ editingService ? 'Edit Service' : 'Add Service' }}</h3>
          <button @click="isModalOpen = false" class="text-gray-400 hover:text-white text-sm">✕</button>
        </div>
        <form @submit.prevent="submitService" class="p-6 space-y-4">
          <p v-if="error" class="text-red-400 text-sm bg-red-400/10 border border-red-400/20 rounded px-3 py-2">{{ error }}</p>
          <div>
            <label class="form-label">Service Name</label>
            <input type="text" v-model="modalForm.name" required class="input-base" />
          </div>
          <div>
            <label class="form-label">Price (DZD)</label>
            <input type="number" v-model="modalForm.price" required min="0" class="input-base" />
          </div>
          <div class="flex items-center justify-between bg-white/5 p-3 rounded-lg">
            <span class="text-sm text-[var(--color-text-primary)]">Favorite / Popular</span>
            <label class="relative inline-flex items-center cursor-pointer">
              <input type="checkbox" v-model="modalForm.is_favorite" class="sr-only peer">
              <div class="w-9 h-5 bg-gray-600 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-[var(--color-primary)]"></div>
            </label>
          </div>
          <div class="flex items-center justify-between bg-white/5 p-3 rounded-lg">
            <span class="text-sm text-[var(--color-text-primary)]">Status</span>
            <select v-model="modalForm.status" class="bg-transparent text-sm text-[var(--color-text-primary)] focus:outline-none">
              <option value="active" class="bg-[var(--color-surface)]">Active</option>
              <option value="inactive" class="bg-[var(--color-surface)]">Inactive</option>
            </select>
          </div>
          <div class="flex gap-3 pt-2">
            <button type="button" @click="isModalOpen = false" class="btn-secondary flex-1">Cancel</button>
            <button type="submit" class="btn-primary flex-1">{{ editingService ? 'Save Changes' : 'Add Service' }}</button>
          </div>
        </form>
      </div>
    </div>
  </MainLayout>
</template>

