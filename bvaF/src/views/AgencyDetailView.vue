<script setup>
import { useI18n } from '@/composables/useI18n'
import MainLayout from '@/components/layout/MainLayout.vue'
import { ref, onMounted, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const router = useRouter()
const { t } = useI18n()
const auth = useAuthStore()
const isAdmin = computed(() => auth.role === 'admin')

const isManagingSubServices = ref(false)

const agency = ref(null)
const overview = ref(null)
const loading = ref(true)
const error = ref('')

const isSubServiceModalOpen = ref(false)
const editingSubService = ref(null)
const subServiceModalError = ref('')
const blankSubServiceForm = () => ({ name: '', price: '' })
const subServiceForm = ref(blankSubServiceForm())

const isServiceModalOpen = ref(false)
const editingService = ref(null)
const serviceModalError = ref('')
const blankServiceForm = () => ({ agency_sub_service_id: '', direction: 'buy', quantity: 1, status: 'in_progress', notes: '' })
const serviceForm = ref(blankServiceForm())

const agencyId = computed(() => route.params.id)

onMounted(async () => { await fetchData() })

const fetchData = async () => {
  loading.value = true; error.value = ''
  try {
    const [agencyRes, overviewRes] = await Promise.all([
      api.get(`/agencies/${agencyId.value}`),
      api.get(`/agencies/${agencyId.value}/overview`),
    ])
    agency.value = agencyRes.data
    overview.value = overviewRes.data
  } catch (err) {
    error.value = err?.response?.data?.message || 'Failed to load agency data.'
  } finally { loading.value = false }
}

const openSubServiceModal = (subService = null) => {
  editingSubService.value = subService
  subServiceForm.value = subService ? { name: subService.name, price: subService.price || '' } : blankSubServiceForm()
  subServiceModalError.value = ''; isSubServiceModalOpen.value = true
}

const submitSubService = async () => {
  try {
    subServiceModalError.value = ''
    if (editingSubService.value) await api.put(`/agencies/${agencyId.value}/sub-services/${editingSubService.value.id}`, subServiceForm.value)
    else await api.post(`/agencies/${agencyId.value}/sub-services`, subServiceForm.value)
    isSubServiceModalOpen.value = false; await fetchData()
  } catch (err) {
    const se = err?.response?.data?.errors
    subServiceModalError.value = se ? Object.values(se).flat().join(' | ') : err?.response?.data?.message || 'Failed to save sub-service.'
  }
}

const deleteSubService = async (subService) => {
  if (!confirm(t('agencies.deleteServiceConfirm'))) return
  try { await api.delete(`/agencies/${agencyId.value}/sub-services/${subService.id}`); await fetchData() }
  catch (err) { alert(err?.response?.data?.message || 'Failed to delete sub-service.') }
}

const openServiceModal = (service = null) => {
  editingService.value = service
  serviceForm.value = service
    ? { agency_sub_service_id: service.agency_sub_service_id, direction: service.direction, quantity: service.quantity || 1, status: service.status || 'in_progress', notes: service.notes || '' }
    : blankServiceForm()
  serviceModalError.value = ''; isServiceModalOpen.value = true
}

const submitService = async () => {
  try {
    serviceModalError.value = ''
    if (editingService.value) await api.put(`/agencies/${agencyId.value}/services/${editingService.value.id}`, serviceForm.value)
    else await api.post(`/agencies/${agencyId.value}/services`, serviceForm.value)
    isServiceModalOpen.value = false; await fetchData()
  } catch (err) {
    const se = err?.response?.data?.errors
    serviceModalError.value = se ? Object.values(se).flat().join(' | ') : err?.response?.data?.message || 'Failed to save service.'
  }
}

const deleteService = async (service) => {
  if (!confirm(t('agencies.deleteServiceConfirm'))) return
  try { await api.delete(`/agencies/${agencyId.value}/services/${service.id}`); await fetchData() }
  catch (err) { alert(err?.response?.data?.message || 'Failed to delete service.') }
}

const formatCurrency = (amount) => new Intl.NumberFormat('fr-DZ', { style: 'currency', currency: 'DZD', maximumFractionDigits: 0 }).format(amount)
const getStatusClass = (s) => s === 'in_progress' ? 'bg-blue-500/10 text-blue-400 border border-blue-500/20' : s === 'completed' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-gray-500/10 text-gray-400 border border-gray-500/20'
const getStatusDotClass = (s) => s === 'in_progress' ? 'bg-blue-400' : s === 'completed' ? 'bg-emerald-400' : 'bg-gray-400'
const formatStatus = (s) => t(`agencies.status_${s}`) || s

const openStatusMenu = ref(null)
const statusMenuPos = ref({ top: 0, left: 0 })

const toggleStatusMenu = (serviceId, event) => {
  if (openStatusMenu.value === serviceId) { openStatusMenu.value = null; return }
  const rect = event.currentTarget.getBoundingClientRect()
  const showAbove = window.innerHeight - rect.bottom < 120
  statusMenuPos.value = { top: showAbove ? rect.top - 4 : rect.bottom + 4, left: rect.left + rect.width / 2, position: showAbove ? 'bottom' : 'top' }
  openStatusMenu.value = serviceId
}

const changeServiceStatus = async (service, newStatus) => {
  openStatusMenu.value = null
  if (!service || service.status === newStatus) return
  try { await api.put(`/agencies/${agencyId.value}/services/${service.id}`, { status: newStatus }); await fetchData() }
  catch (err) { alert(err?.response?.data?.message || 'Failed to update status') }
}

const closeStatusMenu = () => { openStatusMenu.value = null }
</script>

<template>
  <MainLayout>
    <div class="space-y-6">
      <div v-if="loading" class="text-center py-12 text-[var(--color-text-secondary)]">{{ t('common.loading') }}</div>
      <div v-else-if="error" class="card-base p-5 text-red-400 bg-red-400/10">{{ error }}</div>

      <template v-else-if="agency">
        <div v-if="openStatusMenu" @click="closeStatusMenu" class="fixed inset-0 z-40"></div>
        <div v-if="openStatusMenu" class="fixed z-50" :style="{ top: statusMenuPos.top + 'px', left: statusMenuPos.left + 'px', transform: statusMenuPos.position === 'bottom' ? 'translateX(-50%) translateY(-100%)' : 'translateX(-50%)' }">
          <div class="bg-[var(--color-surface)] border border-[var(--color-border)] rounded-lg shadow-xl py-1 min-w-[160px]">
            <button @click="changeServiceStatus(agency.agency_services?.find(s => s.id === openStatusMenu), 'in_progress')" class="w-full flex items-center gap-2 px-3 py-2 text-left hover:bg-white/5 transition-colors" :class="agency.agency_services?.find(s => s.id === openStatusMenu)?.status === 'in_progress' ? 'text-blue-400' : 'text-[var(--color-text-secondary)]'">
              <span class="w-2 h-2 rounded-full bg-blue-400"></span>
              <span class="text-xs font-bold uppercase tracking-wider">{{ t('agencies.status_in_progress') }}</span>
              <svg v-if="agency.agency_services?.find(s => s.id === openStatusMenu)?.status === 'in_progress'" class="w-3.5 h-3.5 ml-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
            </button>
            <button @click="changeServiceStatus(agency.agency_services?.find(s => s.id === openStatusMenu), 'completed')" class="w-full flex items-center gap-2 px-3 py-2 text-left hover:bg-white/5 transition-colors" :class="agency.agency_services?.find(s => s.id === openStatusMenu)?.status === 'completed' ? 'text-emerald-400' : 'text-[var(--color-text-secondary)]'">
              <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
              <span class="text-xs font-bold uppercase tracking-wider">{{ t('agencies.status_completed') }}</span>
              <svg v-if="agency.agency_services?.find(s => s.id === openStatusMenu)?.status === 'completed'" class="w-3.5 h-3.5 ml-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
            </button>
          </div>
        </div>

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
          <div>
            <button @click="router.push('/agencies')" class="text-sm text-[var(--color-text-secondary)] hover:text-[var(--color-primary)] mb-2">← {{ t('agencies.backToAgencies') }}</button>
            <h2 class="page-title font-bold uppercase">{{ agency.company_name }}</h2>
            <p class="page-subtitle mt-1">{{ t('agencies.detailSubtitle') }}</p>
          </div>
          <div class="flex items-center gap-3">
            <div class="flex flex-col text-right"><span class="text-xs text-[var(--color-text-secondary)]">{{ t('agencies.phone1') }}</span><span class="text-sm font-semibold text-[var(--color-text-primary)]">{{ agency.phone_1 || '—' }}</span></div>
            <div v-if="agency.phone_2" class="flex flex-col text-right"><span class="text-xs text-[var(--color-text-secondary)]">{{ t('agencies.phone2') }}</span><span class="text-sm font-semibold text-[var(--color-text-primary)]">{{ agency.phone_2 }}</span></div>
            <div v-if="agency.email" class="flex flex-col text-right"><span class="text-xs text-[var(--color-text-secondary)]">{{ t('common.email') }}</span><span class="text-sm font-semibold text-[var(--color-text-primary)]">{{ agency.email }}</span></div>
          </div>
        </div>

        <!-- Agency Info -->
        <div class="card-base p-6">
          <h3 class="text-xs font-bold uppercase tracking-wider text-[var(--color-text-secondary)] mb-4">{{ t('agencies.agencyInfo') }}</h3>
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-6">
            <div v-if="agency.rc" class="bg-white/5 rounded-lg p-4 border border-[var(--color-border)]"><span class="text-xs font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">RC</span><p class="text-lg font-bold text-[var(--color-text-primary)] font-mono mt-1">{{ agency.rc }}</p></div>
            <div v-if="agency.nif" class="bg-white/5 rounded-lg p-4 border border-[var(--color-border)]"><span class="text-xs font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">NIF</span><p class="text-lg font-bold text-[var(--color-text-primary)] font-mono mt-1">{{ agency.nif }}</p></div>
            <div v-if="agency.bp" class="bg-white/5 rounded-lg p-4 border border-[var(--color-border)]"><span class="text-xs font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">BP</span><p class="text-lg font-bold text-[var(--color-text-primary)] font-mono mt-1">{{ agency.bp }}</p></div>
            <div v-if="agency.nis" class="bg-white/5 rounded-lg p-4 border border-[var(--color-border)]"><span class="text-xs font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">NIS</span><p class="text-lg font-bold text-[var(--color-text-primary)] font-mono mt-1">{{ agency.nis }}</p></div>
          </div>
        </div>

        <!-- Overview -->
        <div v-if="isAdmin && overview" class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div class="card-base p-5"><p class="text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-secondary)] mb-1">{{ t('agencies.totalBought') }}</p><p class="text-2xl font-bold uppercase text-amber-400">{{ formatCurrency(overview.total_bought) }}</p></div>
          <div class="card-base p-5"><p class="text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-secondary)] mb-1">{{ t('agencies.totalSold') }}</p><p class="text-2xl font-bold uppercase text-emerald-400">{{ formatCurrency(overview.total_sold) }}</p></div>
          <div class="card-base p-5"><p class="text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-secondary)] mb-1">{{ t('agencies.balance') }}</p><p class="text-2xl font-bold uppercase" :class="overview.balance >= 0 ? 'text-emerald-400' : 'text-amber-400'">{{ overview.balance >= 0 ? '+' : '' }}{{ formatCurrency(overview.balance) }}</p></div>
        </div>


        <!-- Services (Deals) -->
        <div class="card-base overflow-hidden">
          <div class="p-4 border-b border-[var(--color-border)] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <h3 class="text-sm font-bold uppercase tracking-wider text-[var(--color-text-primary)]">{{ t('agencies.deals') }}</h3>
            <div class="flex items-center gap-2">
              <button v-if="isAdmin" @click="isManagingSubServices = !isManagingSubServices" class="text-xs px-3 py-1.5 rounded-lg border transition-colors" :class="isManagingSubServices ? 'border-[var(--color-primary)] bg-[var(--color-primary)]/10 text-[var(--color-primary)]' : 'border-[var(--color-border)] text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)] hover:border-[var(--color-primary)]/50'">
                <span class="inline-flex items-center gap-1.5">
                  <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                  {{ t('agencies.services') }}
                </span>
              </button>
              <button @click="openServiceModal()" class="btn-primary text-sm" :disabled="!agency.agency_sub_services?.length">{{ t('agencies.addDeal') }}</button>
            </div>
          </div>

          <!-- Inline Sub-Service Management -->
          <div v-if="isAdmin && isManagingSubServices" class="px-4 py-3 border-b border-[var(--color-border)] bg-white/[0.02]">
            <div class="flex items-center justify-between mb-3">
              <span class="text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">{{ t('agencies.services') }}</span>
              <button @click="openSubServiceModal()" class="text-[11px] font-bold uppercase tracking-wider text-[var(--color-primary)] hover:text-[var(--color-primary-hover)] transition-colors flex items-center gap-1">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" /></svg>
                {{ t('agencies.addService') }}
              </button>
            </div>
            <div v-if="agency.agency_sub_services?.length" class="space-y-1.5">
              <div v-for="sub in agency.agency_sub_services" :key="sub.id" class="flex items-center justify-between px-3 py-2 rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)]">
                <div class="flex items-center gap-3 min-w-0">
                  <span class="text-sm font-semibold text-[var(--color-text-primary)] truncate">{{ sub.name }}</span>
                  <span class="text-xs font-bold text-[var(--color-primary)] shrink-0">{{ formatCurrency(sub.price) }}</span>
                </div>
                <div class="flex items-center gap-1 shrink-0">
                  <button @click="openSubServiceModal(sub)" class="w-7 h-7 rounded flex items-center justify-center text-[var(--color-text-secondary)] hover:text-[var(--color-primary)] hover:bg-[var(--color-primary)]/10 transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                  </button>
                  <button @click="deleteSubService(sub)" class="w-7 h-7 rounded flex items-center justify-center text-[var(--color-text-secondary)] hover:text-red-400 hover:bg-red-400/10 transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                  </button>
                </div>
              </div>
            </div>
            <p v-else class="text-xs text-[var(--color-text-secondary)] text-center py-3">{{ t('agencies.noServices') }}</p>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-sm">
              <thead><tr class="border-b border-[var(--color-border)]">
                <th class="text-left px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">{{ t('agencies.subService') }}</th>
                <th class="text-center px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">Qte</th>
                <th class="text-left px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">{{ t('agencies.subClient') }}</th>
                <th class="text-left px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">{{ t('agencies.direction') }}</th>
                <th v-if="isAdmin" class="text-left px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">{{ t('agencies.price') }}</th>
                <th class="text-center px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">{{ t('common.status') }}</th>
                <th class="text-center px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">{{ t('common.actions') }}</th>
              </tr></thead>
              <tbody>
                <tr v-for="service in agency.agency_services" :key="service.id" class="border-b border-[var(--color-border)] hover:bg-white/[0.02] transition-colors cursor-pointer" @click="router.push(`/agencies/${agencyId}/services/${service.id}`)">
                  <td class="px-4 py-3 font-semibold text-[var(--color-text-primary)]">{{ service.sub_service?.name || '—' }}</td>
                  <td class="px-4 py-3 text-center">
                    <span class="inline-flex items-center justify-center min-w-[24px] h-6 px-1.5 rounded bg-[var(--color-primary)]/10 text-[var(--color-primary)] text-xs font-bold">{{ service.quantity || 1 }}</span>
                  </td>
                  <td class="px-4 py-3 text-[var(--color-text-primary)] uppercase">{{ service.notes || '—' }}</td>
                  <td class="px-4 py-3"><span class="badge" :class="service.direction === 'buy' ? 'bg-amber-500/10 text-amber-400' : 'bg-emerald-500/10 text-emerald-400'">{{ service.direction === 'buy' ? t('agencies.buy') : t('agencies.sell') }}</span></td>
                  <td v-if="isAdmin" class="px-4 py-3 text-[var(--color-text-secondary)]">
                    <span class="font-extrabold uppercase text-[15px]">{{ formatCurrency(service.sub_service?.price || 0) }}</span>
                  </td>
                  <td class="px-4 py-3 text-center">
                    <button @click.stop="toggleStatusMenu(service.id, $event)" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider cursor-pointer hover:opacity-80 transition-opacity" :class="getStatusClass(service.status)">
                      <span class="w-1.5 h-1.5 rounded-full" :class="getStatusDotClass(service.status)"></span>
                      {{ formatStatus(service.status) }}
                      <svg class="w-3 h-3 opacity-50 ml-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                    </button>
                  </td>
                  <td class="px-4 py-3 text-center"><div class="flex gap-1.5 justify-center">
                    <button @click.stop="openServiceModal(service)" class="action-btn action-btn-edit">{{ t('common.edit') }}</button>
                    <button v-if="isAdmin" @click.stop="deleteService(service)" class="action-btn action-btn-delete">{{ t('common.delete') }}</button>
                  </div></td>
                </tr>
                <tr v-if="!agency.agency_services?.length"><td :colspan="isAdmin ? 7 : 6" class="px-4 py-12 text-center text-[var(--color-text-secondary)]">{{ t('agencies.noDeals') }}</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </template>
    </div>



    <!-- Service (Deal) Modal -->
    <div v-if="isServiceModalOpen" class="fixed inset-0 z-50 flex items-start sm:items-center justify-center p-2 sm:p-4 bg-black/60 backdrop-blur-sm overflow-y-auto">
      <div class="bg-[var(--color-surface)] border border-[var(--color-border)] rounded-xl w-full max-w-lg shadow-2xl my-4 sm:my-0 max-h-[calc(100vh-2rem)] sm:max-h-[90vh] overflow-y-auto">
        <div class="px-4 sm:px-6 py-4 border-b border-[var(--color-border)] flex items-center justify-between sticky top-0 bg-[var(--color-surface)] z-10">
          <div class="flex items-center gap-3">
            <div class="w-8 sm:w-9 h-8 sm:h-9 rounded-lg bg-[var(--color-primary)]/10 flex items-center justify-center flex-shrink-0"><svg class="w-4 sm:w-5 h-4 sm:h-5 text-[var(--color-primary)]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" /></svg></div>
            <div class="min-w-0"><h3 class="text-xs sm:text-sm font-bold uppercase tracking-wider text-[var(--color-text-primary)] truncate">{{ editingService ? t('common.edit') : (t('agencies.addDeal') || 'Add Deal') }}</h3><p class="text-[10px] sm:text-[11px] text-[var(--color-text-secondary)] truncate">{{ agency?.company_name }}</p></div>
          </div>
          <button @click="isServiceModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)] hover:bg-white/5 flex-shrink-0"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
        </div>
        <form @submit.prevent="submitService" class="px-4 sm:px-6 py-5 space-y-5">
          <p v-if="serviceModalError" class="text-red-400 text-xs font-medium bg-red-400/10 border border-red-400/20 rounded-lg px-4 py-3">{{ serviceModalError }}</p>

          <div><label class="form-label">{{ t('agencies.subService') }} <span class="required-asterisk">*</span></label>
            <select v-model="serviceForm.agency_sub_service_id" required class="input-base" :disabled="!isAdmin && !!editingService">
              <option value="" disabled>{{ t('agencies.subService') }}...</option>
              <option v-for="sub in agency.agency_sub_services" :key="sub.id" :value="sub.id">{{ sub.name }} <template v-if="isAdmin">— {{ formatCurrency(sub.price) }}</template></option>
            </select></div>

          <div><label class="form-label">{{ t('agencies.direction') }} <span class="required-asterisk">*</span></label>
            <div class="grid grid-cols-2 gap-2 sm:gap-3 mt-1">
              <button type="button" @click="serviceForm.direction = 'buy'" class="relative flex flex-col items-center gap-1.5 p-2.5 sm:p-3 rounded-lg border-2 transition-all duration-200" :class="serviceForm.direction === 'buy' ? 'border-amber-500 bg-amber-500/10' : 'border-white/10 bg-amber-500/5 hover:border-amber-500/30'">
                <svg class="w-5 h-5" :class="serviceForm.direction === 'buy' ? 'text-amber-400' : 'text-amber-400/40'" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2m0 0H21l-3 9H8.4M3 3l1.4 7m0 0L6 17h12M7.5 21a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zm9 0a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z" /></svg>
                <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-center" :class="serviceForm.direction === 'buy' ? 'text-amber-400' : 'text-amber-400/40'">{{ t('agencies.buy') }}</span>
              </button>
              <button type="button" @click="serviceForm.direction = 'sell'" class="relative flex flex-col items-center gap-1.5 p-2.5 sm:p-3 rounded-lg border-2 transition-all duration-200" :class="serviceForm.direction === 'sell' ? 'border-emerald-500 bg-emerald-500/10' : 'border-white/10 bg-emerald-500/5 hover:border-emerald-500/30'">
                <svg class="w-5 h-5" :class="serviceForm.direction === 'sell' ? 'text-emerald-400' : 'text-emerald-400/40'" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" /></svg>
                <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-center" :class="serviceForm.direction === 'sell' ? 'text-emerald-400' : 'text-emerald-400/40'">{{ t('agencies.sell') }}</span>
              </button>
            </div></div>

          <div><label class="form-label">{{ t('agencies.subClient') }}</label><input type="text" v-model="serviceForm.notes" class="input-base" /></div>

          <div>
            <label class="form-label">Quantité</label>
            <div class="flex items-center gap-3 mt-1">
              <div class="flex items-center rounded-lg border border-[var(--color-border)] bg-black/10 overflow-hidden">
                <button type="button" @click="serviceForm.quantity = Math.max(1, (serviceForm.quantity || 1) - 1)" class="w-9 h-9 flex items-center justify-center text-[var(--color-text-secondary)] hover:bg-white/10 hover:text-[var(--color-text-primary)] transition-colors text-sm font-bold border-r border-[var(--color-border)]">&minus;</button>
                <span class="w-10 text-center text-sm font-bold text-[var(--color-text-primary)]">{{ serviceForm.quantity || 1 }}</span>
                <button type="button" @click="serviceForm.quantity = (serviceForm.quantity || 1) + 1" class="w-9 h-9 flex items-center justify-center text-[var(--color-text-secondary)] hover:bg-white/10 hover:text-[var(--color-text-primary)] transition-colors text-sm font-bold border-l border-[var(--color-border)]">&plus;</button>
              </div>
            </div>
          </div>

          <div><label class="form-label">{{ t('common.status') }}</label>
            <div class="grid grid-cols-2 gap-3 mt-1">
              <button type="button" @click="serviceForm.status = 'in_progress'" class="relative flex flex-col items-center gap-1.5 p-3 rounded-lg border-2 transition-all duration-200" :class="serviceForm.status === 'in_progress' ? 'border-blue-500 bg-blue-500/10' : 'border-white/10 bg-blue-500/5 hover:border-blue-500/30'">
                <svg class="w-5 h-5" :class="serviceForm.status === 'in_progress' ? 'text-blue-400' : 'text-blue-400/40'" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <span class="text-[11px] font-bold uppercase tracking-wider text-center" :class="serviceForm.status === 'in_progress' ? 'text-blue-400' : 'text-blue-400/40'">{{ t('agencies.status_in_progress') }}</span>
              </button>
              <button type="button" @click="serviceForm.status = 'completed'" class="relative flex flex-col items-center gap-1.5 p-3 rounded-lg border-2 transition-all duration-200" :class="serviceForm.status === 'completed' ? 'border-emerald-500 bg-emerald-500/10' : 'border-white/10 bg-emerald-500/5 hover:border-emerald-500/30'">
                <svg class="w-5 h-5" :class="serviceForm.status === 'completed' ? 'text-emerald-400' : 'text-emerald-400/40'" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <span class="text-[11px] font-bold uppercase tracking-wider text-center" :class="serviceForm.status === 'completed' ? 'text-emerald-400' : 'text-emerald-400/40'">{{ t('agencies.status_completed') }}</span>
              </button>
            </div></div>

          <div class="flex gap-3 pt-4 pb-2 px-4 sm:px-0 border-t border-[var(--color-border)] sticky bottom-0 bg-[var(--color-surface)] -mx-4 sm:mx-0 sm:static">
            <button type="button" @click="isServiceModalOpen = false" class="btn-secondary flex-1">{{ t('common.cancel') }}</button>
            <button type="submit" class="btn-primary flex-1">{{ editingService ? t('common.saveChanges') : (t('agencies.addDeal') || 'Add Deal') }}</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Sub-Service Modal -->
    <div v-if="isSubServiceModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
      <div class="bg-[var(--color-surface)] border border-[var(--color-border)] rounded-xl w-full max-w-md shadow-2xl">
        <div class="px-6 py-4 border-b border-[var(--color-border)] flex items-center justify-between">
          <h3 class="text-sm font-bold uppercase tracking-wider text-[var(--color-text-primary)]">{{ editingSubService ? t('common.edit') : t('agencies.addService') }}</h3>
          <button @click="isSubServiceModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)] hover:bg-white/5"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
        </div>
        <form @submit.prevent="submitSubService" class="px-6 py-5 space-y-5">
          <p v-if="subServiceModalError" class="text-red-400 text-xs font-medium bg-red-400/10 border border-red-400/20 rounded-lg px-4 py-3">{{ subServiceModalError }}</p>
          <div><label class="form-label">{{ t('agencies.subService') }} <span class="required-asterisk">*</span></label><input type="text" v-model="subServiceForm.name" required class="input-base" /></div>
          <div><label class="form-label">{{ t('agencies.price') }} <span class="required-asterisk">*</span></label><input type="number" v-model.number="subServiceForm.price" required min="0" class="input-base" /></div>
          <div class="flex gap-3 pt-3 border-t border-[var(--color-border)]">
            <button type="button" @click="isSubServiceModalOpen = false" class="btn-secondary flex-1">{{ t('common.cancel') }}</button>
            <button type="submit" class="btn-primary flex-1">{{ editingSubService ? t('common.saveChanges') : t('agencies.addService') }}</button>
          </div>
        </form>
      </div>
    </div>
  </MainLayout>
</template>
