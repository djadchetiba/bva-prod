<script setup>
import { useI18n } from '@/composables/useI18n'
import MainLayout from '@/components/layout/MainLayout.vue'
import CountryDropdown from '@/components/CountryDropdown.vue'
import { ref, onMounted, computed } from 'vue'
import api from '@/services/api'
import { useServicesStore } from '@/stores/services'

const servicesStore = useServicesStore()
const { t } = useI18n()
const isModalOpen = ref(false)
const editingService = ref(null)
const error = ref('')
const blankServiceForm = () => ({
  name: '',
  max_discount: '',
  is_favorite: false,
  status: 'active',
  sub_services: [],
})
const modalForm = ref(blankServiceForm())
const searchQuery = ref('')

const countries = [
  { code: 'france', flag: '/assets/flags/france.png' },
  { code: 'italie', flag: '/assets/flags/italy.png' },
  { code: 'espagne', flag: '/assets/flags/spain.png' },
  { code: 'hollande', flag: '/assets/flags/holland.png' },
  { code: 'allemagne', flag: '/assets/flags/germany.png' },
  { code: 'belgique', flag: '/assets/flags/belgium.png' },
  { code: 'portugal', flag: '/assets/flags/portugal.png' },
  { code: 'malte', flag: '/assets/flags/malta.png' },
  { code: 'hongrie', flag: '/assets/flags/hangary.png' },
  { code: 'grèce', flag: '/assets/flags/greece.png' },
  { code: 'suisse', flag: '/assets/flags/swizeralnd.png' },
  { code: 'uk', flag: '/assets/flags/uk.png' },
  { code: 'canada', flag: '/assets/flags/canada.png' },
  { code: 'usa', flag: '/assets/flags/usa.png' },
  { code: 'china', flag: '/assets/flags/china.png' },
  { code: 'malaysia', flag: '/assets/flags/malaysia.png' },
  { code: 'autriche', flag: '/assets/flags/austria.png' },
  { code: 'azerbaïdjan', flag: '/assets/flags/azerbaijan.png' },
  { code: 'croatie', flag: '/assets/flags/croatia.png' },
  { code: 'tchéquie', flag: '/assets/flags/czech.png' },
  { code: 'danemark', flag: '/assets/flags/denmark.png' },
  { code: 'égypte', flag: '/assets/flags/egypt.png' },
  { code: 'finlande', flag: '/assets/flags/finland.png' },
  { code: 'inde', flag: '/assets/flags/india.png' },
  { code: 'indonésie', flag: '/assets/flags/indonesia.png' },
  { code: 'iran', flag: '/assets/flags/iran.png' },
  { code: 'japon', flag: '/assets/flags/japan.png' },
  { code: 'qatar', flag: '/assets/flags/qatar.png' },
  { code: 'arabie_saoudite', flag: '/assets/flags/saudia.png' },
  { code: 'singapour', flag: '/assets/flags/singaoore.png' },
  { code: 'slovénie', flag: '/assets/flags/slovenia.png' },
  { code: 'afrique_du_sud', flag: '/assets/flags/southafrica.png' },
  { code: 'corée_du_sud', flag: '/assets/flags/southkorea.png' },
  { code: 'suède', flag: '/assets/flags/swenden.png' },
  { code: 'tanzanie', flag: '/assets/flags/tanzania.png' },
  { code: 'thaïlande', flag: '/assets/flags/thailand.png' },
  { code: 'turquie', flag: '/assets/flags/turkey.png' },
  { code: 'vietnam', flag: '/assets/flags/vietnam.png' },
  { code: 'ouzbékistan', flag: '/assets/flags/uzepakistan.png' }
]

const getCountryInfo = (countryCode) => {
  if (!countryCode) return null
  return countries.find(country => country.code === countryCode.toLowerCase())
}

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
    ? {
        name: service.name,
        max_discount: service.max_discount ?? '',
        is_favorite: service.is_favorite,
        status: service.status,
        sub_services: Object.values(service.sub_services || {}).map(s => ({ name: s.name || '', price: s.price || '' })),
      }
    : blankServiceForm()
  error.value = ''
  isModalOpen.value = true
}

const subServiceCount = (service) => Object.keys(service?.sub_services || {}).length

const addSubService = () => {
  modalForm.value.sub_services.push({ name: '', price: '' })
}

const removeSubService = (index) => {
  modalForm.value.sub_services.splice(index, 1)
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
          class="bg-[var(--color-surface)] border border-[var(--color-border)] rounded-lg p-5 group relative hover:shadow-lg hover:border-[var(--color-primary)]/40 transition-all duration-300 flex flex-col">
          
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
          <div class="flex items-center gap-2 mb-1">
            <img 
              v-if="getCountryInfo(service.name)" 
              :src="getCountryInfo(service.name).flag" 
              :alt="t(`countries.${service.name.toLowerCase()}`)"
              class="w-8 h-8 rounded-full object-cover border border-[var(--color-border)]"
            />
            <h3 class="text-sm font-bold text-[var(--color-text-primary)] uppercase tracking-wide">{{ service.name ? t(`countries.${service.name.toLowerCase()}`) : t('common.unknown') }}</h3>
          </div>
          <p class="text-2xl font-extrabold text-[var(--color-primary)] mb-auto">{{ Math.round(service.price) }} <span class="text-xs font-semibold opacity-70">DZD</span></p>
          <div class="mt-3 min-h-8 space-y-1">
            <p v-if="service.max_discount > 0" class="text-xs text-amber-400">
              {{ t('services.maxDiscountCard', { amount: Math.round(service.max_discount) }) }}
            </p>
            <p v-if="subServiceCount(service)" class="text-xs text-[var(--color-text-secondary)]">
              {{ t('services.enabledSubServices', { count: subServiceCount(service) }) }}
            </p>
            <p v-else class="text-xs text-[var(--color-text-secondary)] opacity-70">{{ t('services.noSubServices') }}</p>
          </div>

          <!-- Footer: status + actions -->
          <div class="flex items-center justify-between mt-5 pt-4 border-t border-[var(--color-border)]">
            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-1 rounded-full" 
              :class="service.status === 'active' ? 'bg-emerald-500/10 text-emerald-500' : 'bg-gray-500/10 text-gray-400'">
              {{ service.status === 'active' ? t('common.active') : t('common.inactive') }}
            </span>
            <div class="flex gap-1.5 transition-opacity">
              <button @click="openModal(service)" class="action-btn action-btn-edit">{{ t('common.edit') }}</button>
              <button @click="deleteService(service)" class="action-btn action-btn-delete">{{ t('common.delete') }}</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal -->
    <div v-if="isModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
      <div class="bg-[var(--color-surface)] border border-[var(--color-border)] rounded-xl w-full max-w-3xl shadow-2xl max-h-[90vh] overflow-y-auto">
        <!-- Header -->
        <div class="px-6 py-4 border-b border-[var(--color-border)] flex items-center justify-between sticky top-0 bg-[var(--color-surface)] z-10">
          <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-[var(--color-primary)]/10 flex items-center justify-center">
              <svg class="w-5 h-5 text-[var(--color-primary)]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" /></svg>
            </div>
            <div>
              <h3 class="text-sm font-bold uppercase tracking-wider text-[var(--color-text-primary)]">{{ editingService ? t('services.editService') : t('services.addService') }}</h3>
              <p class="text-[11px] text-[var(--color-text-secondary)]">{{ t('services.subtitle') }}</p>
            </div>
          </div>
          <button @click="isModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)] hover:bg-white/5 transition-colors">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
          </button>
        </div>

        <form @submit.prevent="submitService" class="p-6 space-y-6">
          <p v-if="error" class="text-red-400 text-xs font-medium bg-red-400/10 border border-red-400/20 rounded-lg px-4 py-3">{{ error }}</p>

          <!-- Primary Info Section -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
              <label class="form-label">{{ t('services.serviceName') }} <span class="required-asterisk">*</span></label>
              <CountryDropdown v-model="modalForm.name" required :placeholder="t('countryDropdown.selectCountry')" />
            </div>
            <div>
              <label class="form-label">{{ t('services.maxDiscount') }}</label>
              <input type="number" v-model="modalForm.max_discount" min="0" class="input-base" />
              <p class="text-[11px] text-[var(--color-text-secondary)] mt-1.5">{{ t('services.maxDiscountHint') }}</p>
            </div>
          </div>

          <!-- Settings Grid -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div class="flex flex-col gap-3">
              <!-- Status Toggle -->
              <div class="flex-1 flex items-center justify-between bg-white/5 p-3 rounded-lg border border-[var(--color-border)]">
                <div class="flex items-center gap-2">
                  <svg class="w-4 h-4 text-[var(--color-text-secondary)]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                  <span class="text-sm font-medium text-[var(--color-text-primary)]">{{ t('common.status') }}</span>
                </div>
                <select v-model="modalForm.status" class="bg-transparent text-sm font-bold uppercase tracking-wider text-[var(--color-primary)] focus:outline-none cursor-pointer">
                  <option value="active" class="bg-[var(--color-surface)] text-emerald-400">{{ t('common.active') }}</option>
                  <option value="inactive" class="bg-[var(--color-surface)] text-gray-400">{{ t('common.inactive') }}</option>
                </select>
              </div>
              <!-- Favorite Toggle -->
              <div class="flex-1 flex items-center justify-between bg-white/5 p-3 rounded-lg border border-[var(--color-border)]">
                <div class="flex items-center gap-2">
                  <svg class="w-4 h-4 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" /></svg>
                  <span class="text-sm font-medium text-[var(--color-text-primary)]">{{ t('services.favoritePopular') }}</span>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                  <input type="checkbox" v-model="modalForm.is_favorite" class="sr-only peer">
                  <div class="w-10 h-5 bg-gray-600 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-amber-500"></div>
                </label>
              </div>
            </div>
          </div>

          <!-- Sub-services Section -->
          <div class="border-t border-[var(--color-border)] pt-5">
            <div class="flex items-center justify-between gap-3 mb-4">
              <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-[var(--color-primary)]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16" /></svg>
                <label class="text-xs font-bold uppercase tracking-wider text-[var(--color-text-primary)]">{{ t('services.subServices') }}</label>
              </div>
              <button type="button" @click="addSubService" class="text-xs font-bold text-[var(--color-primary)] hover:underline flex items-center gap-1">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                {{ t('services.addSubService') }}
              </button>
            </div>
            <div v-if="modalForm.sub_services.length" class="space-y-3">
              <div
                v-for="(sub, index) in modalForm.sub_services"
                :key="index"
                class="flex items-center gap-3 p-3"
              >
                <div class="flex-1">
                  <input
                    type="text"
                    v-model="sub.name"
                    required
                    :placeholder="t('services.subServiceNamePlaceholder')"
                    class="input-base h-9 text-sm"
                  />
                </div>
                <div class="relative w-32">
                  <input
                    type="number"
                    min="0"
                    v-model.number="sub.price"
                    required
                    class="input-base h-9 text-sm"
                  />
                </div>
                <button type="button" @click="removeSubService(index)" class="w-8 h-8 rounded-lg flex items-center justify-center text-red-400 hover:bg-red-400/10 transition-colors shrink-0">
                  <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3m-4 0h14" /></svg>
                </button>
              </div>
            </div>
            <p v-else class="text-xs text-[var(--color-text-secondary)] opacity-70 py-3">{{ t('services.noSubServicesHint') }}</p>
          </div>

          <!-- Actions -->
          <div class="flex gap-3 pt-3 border-t border-[var(--color-border)] sticky bottom-0 bg-[var(--color-surface)]">
            <button type="button" @click="isModalOpen = false" class="btn-secondary flex-1">{{ t('common.cancel') }}</button>
            <button type="submit" class="btn-primary flex-1">{{ editingService ? t('common.saveChanges') : t('services.add') }}</button>
          </div>
        </form>
      </div>
    </div>
  </MainLayout>
</template>
