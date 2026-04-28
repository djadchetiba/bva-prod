<script setup>
import { useI18n } from '@/composables/useI18n'
import MainLayout from '@/components/layout/MainLayout.vue'
import { ref, onMounted, computed } from 'vue'
import api from '@/services/api'
import { useServicesStore } from '@/stores/services'

const servicesStore = useServicesStore()
const { t } = useI18n()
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
    error.value = err?.response?.data?.message || t('services.saveFailed')
  }
}

const deleteService = async (service) => {
  if (!confirm(t('services.deleteConfirm', { name: service.name }))) return
  try {
    await api.delete(`/services/${service.id}`)
    await servicesStore.fetchServices()
  } catch (err) {
    alert(err?.response?.data?.message || t('services.deleteFailed'))
  }
}

const toggleFavorite = async (service) => {
  try {
    await api.patch(`/services/${service.id}/toggle-favorite`)
    service.is_favorite = !service.is_favorite
  } catch (err) {
    alert(t('services.toggleFavoriteFailed'))
  }
}
</script>

<template>
  <MainLayout>
    <div class="space-y-6">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <h2 class="page-title">{{ t('services.title') }}</h2>
          <p class="page-subtitle mt-1">{{ t('services.subtitle') }}</p>
        </div>
        <div class="flex items-center gap-3">
          <div class="relative w-full sm:w-64">
            <input type="text" v-model="searchQuery" :placeholder="t('services.searchPlaceholder')" class="input-base h-9 text-sm px-3" />
          </div>
          <button @click="openModal()" class="btn-primary flex items-center">{{ t('services.addService') }}
          </button>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
        <div v-for="service in filteredServices" :key="service.id" 
          class="bg-[var(--color-surface)] border border-gray-200 dark:border-[#1e293b] rounded-xl p-5 group relative hover:shadow-lg hover:border-[var(--color-primary)]/40 transition-all duration-300 flex flex-col">
          
          <!-- Top row: icon + favorite -->
          <div class="flex justify-between items-center mb-4">
            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-blue-500/20 to-purple-500/20 flex items-center justify-center">
              <svg class="w-4 h-4 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
            </div>
            <button @click="toggleFavorite(service)" class="w-7 h-7 rounded-full flex items-center justify-center transition-colors" 
              :class="service.is_favorite ? 'bg-amber-500/10 text-amber-400' : 'bg-white/5 text-gray-500 hover:text-amber-400 hover:bg-amber-500/10'">
              {{ service.is_favorite ? '★' : '☆' }}
            </button>
          </div>

          <!-- Name + Price -->
          <h3 class="text-sm font-bold text-[var(--color-text-primary)] uppercase tracking-wide mb-1">{{ service.name }}</h3>
          <p class="text-2xl font-extrabold text-[var(--color-primary)] mb-auto">{{ Math.round(service.price) }} <span class="text-xs font-semibold opacity-70">DZD</span></p>

          <!-- Footer: status + actions -->
          <div class="flex items-center justify-between mt-5 pt-4 border-t border-gray-100 dark:border-[#1e293b]">
            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-1 rounded-full" 
              :class="service.status === 'active' ? 'bg-emerald-500/10 text-emerald-500' : 'bg-gray-500/10 text-gray-400'">
              {{ service.status === 'active' ? t('common.active') : t('common.inactive') }}
            </span>
            <div class="flex gap-1.5 opacity-0 group-hover:opacity-100 transition-opacity">
              <button @click="openModal(service)" class="action-btn action-btn-edit">{{ t('common.edit') }}</button>
              <button @click="deleteService(service)" class="action-btn action-btn-delete">{{ t('common.delete') }}</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal -->
    <div v-if="isModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
      <div class="bg-[var(--color-surface)] border border-white/10 rounded-lg w-full max-w-md shadow-2xl">
        <div class="p-6 border-b border-white/5 flex justify-between items-center">
          <h3 class="text-lg font-bold text-[var(--color-text-primary)]">{{ editingService ? t('services.editService') : t('services.addService') }}</h3>
          <button @click="isModalOpen = false" class="text-gray-400 hover:text-white text-sm">✕</button>
        </div>
        <form @submit.prevent="submitService" class="p-6 space-y-4">
          <p v-if="error" class="text-red-400 text-sm bg-red-400/10 border border-red-400/20 rounded px-3 py-2">{{ error }}</p>
          <div>
            <label class="form-label">{{ t('services.serviceName') }}</label>
            <input type="text" v-model="modalForm.name" required class="input-base" />
          </div>
          <div>
            <label class="form-label">{{ t('services.price') }}</label>
            <input type="number" v-model="modalForm.price" required min="0" class="input-base" />
          </div>
          <div class="flex items-center justify-between bg-white/5 p-3 rounded-lg">
            <span class="text-sm text-[var(--color-text-primary)]">{{ t('services.favoritePopular') }}</span>
            <label class="relative inline-flex items-center cursor-pointer">
              <input type="checkbox" v-model="modalForm.is_favorite" class="sr-only peer">
              <div class="w-9 h-5 bg-gray-600 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-[var(--color-primary)]"></div>
            </label>
          </div>
          <div class="flex items-center justify-between bg-white/5 p-3 rounded-lg">
            <span class="text-sm text-[var(--color-text-primary)]">{{ t('common.status') }}</span>
            <select v-model="modalForm.status" class="bg-transparent text-sm text-[var(--color-text-primary)] focus:outline-none">
              <option value="active" class="bg-[var(--color-surface)]">{{ t('common.active') }}</option>
              <option value="inactive" class="bg-[var(--color-surface)]">{{ t('common.inactive') }}</option>
            </select>
          </div>
          <div class="flex gap-3 pt-2">
            <button type="button" @click="isModalOpen = false" class="btn-secondary flex-1">{{ t('common.cancel') }}</button>
            <button type="submit" class="btn-primary flex-1">{{ editingService ? t('common.saveChanges') : t('services.add') }}</button>
          </div>
        </form>
      </div>
    </div>
  </MainLayout>
</template>

