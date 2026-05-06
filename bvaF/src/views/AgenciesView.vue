<script setup>
import { useI18n } from '@/composables/useI18n'
import MainLayout from '@/components/layout/MainLayout.vue'
import { ref, onMounted, computed } from 'vue'
import api from '@/services/api'
import { useAgenciesStore } from '@/stores/agencies'
import { useAuthStore } from '@/stores/auth'

const agenciesStore = useAgenciesStore()
const auth = useAuthStore()
const { t } = useI18n()
const isAdmin = computed(() => auth.role === 'admin')

const isModalOpen = ref(false)
const editingAgency = ref(null)
const error = ref('')
const searchQuery = ref('')

const blankForm = () => ({
  company_name: '',
  phone_1: '',
  phone_2: '',
  email: '',
  rc: '',
  nif: '',
  bp: '',
  nis: '',
  is_visible: false,
})
const modalForm = ref(blankForm())

onMounted(() => agenciesStore.fetchAgencies())

const filteredAgencies = computed(() => {
  if (!searchQuery.value) return agenciesStore.agencies
  const q = searchQuery.value.toLowerCase()
  return agenciesStore.agencies.filter(a =>
    a.company_name.toLowerCase().includes(q) ||
    (a.phone_1 || '').includes(q) ||
    (a.email || '').toLowerCase().includes(q) ||
    (a.rc || '').toLowerCase().includes(q) ||
    (a.nif || '').toLowerCase().includes(q)
  )
})

const openModal = (agency = null) => {
  editingAgency.value = agency
  modalForm.value = agency
    ? {
        company_name: agency.company_name,
        phone_1: agency.phone_1 || '',
        phone_2: agency.phone_2 || '',
        email: agency.email || '',
        rc: agency.rc || '',
        nif: agency.nif || '',
        bp: agency.bp || '',
        nis: agency.nis || '',
        is_visible: agency.is_visible,
      }
    : blankForm()
  error.value = ''
  isModalOpen.value = true
}

const submitAgency = async () => {
  try {
    error.value = ''
    if (editingAgency.value) {
      await api.put(`/agencies/${editingAgency.value.id}`, modalForm.value)
    } else {
      await api.post('/agencies', modalForm.value)
    }
    isModalOpen.value = false
    await agenciesStore.fetchAgencies()
  } catch (err) {
    const serverErrors = err?.response?.data?.errors
    if (serverErrors) {
      error.value = Object.values(serverErrors).flat().join(' | ')
    } else {
      error.value = err?.response?.data?.message || t('agencies.saveFailed')
    }
  }
}

const deleteAgency = async (agency) => {
  if (!confirm(t('agencies.deleteConfirm', { name: agency.company_name }))) return
  try {
    await api.delete(`/agencies/${agency.id}`)
    await agenciesStore.fetchAgencies()
  } catch (err) {
    alert(err?.response?.data?.message || t('agencies.deleteFailed'))
  }
}

const toggleVisibility = async (agency) => {
  try {
    await api.patch(`/agencies/${agency.id}/toggle-visibility`)
    agency.is_visible = !agency.is_visible
  } catch (err) {
    alert(t('agencies.toggleFailed'))
  }
}
</script>

<template>
  <MainLayout>
    <div class="space-y-6">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <h2 class="page-title">{{ t('agencies.title') }}</h2>
          <p class="page-subtitle mt-1">{{ t('agencies.subtitle') }}</p>
        </div>
        <div class="flex items-center gap-3">
          <div class="relative w-full sm:w-64">
            <input type="text" v-model="searchQuery" :placeholder="t('agencies.searchPlaceholder')" class="input-base h-9 text-sm px-3" />
          </div>
          <button v-if="isAdmin" @click="openModal()" class="btn-primary flex items-center">{{ t('agencies.addAgency') }}</button>
        </div>
      </div>

      <!-- Table -->
      <div class="card-base p-0 overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-sm min-w-[600px]">
            <thead>
              <tr class="border-b border-[var(--color-border)]">
                <th class="text-left px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">{{ t('agencies.companyName') }}</th>
                <th class="text-left px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">{{ t('agencies.phone1') }}</th>
                <th class="text-left px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">{{ t('common.email') }}</th>
                <th v-if="isAdmin" class="text-center px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">{{ t('agencies.visible') }}</th>
                <th v-if="isAdmin" class="text-center px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">{{ t('common.actions') }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="agency in filteredAgencies" :key="agency.id" class="border-b border-[var(--color-border)] hover:bg-white/[0.02] transition-colors">
                <td class="px-4 py-3">
                  <div class="font-semibold text-[var(--color-text-primary)]">
                    <router-link :to="`/agencies/${agency.id}`" class="font-extrabold uppercase text-[15px] hover:text-[var(--color-primary)] transition-colors">{{ agency.company_name }}</router-link>
                  </div>
                  <div class="text-[11px] text-[var(--color-text-secondary)] mt-0.5 flex flex-wrap gap-x-3 gap-y-0">
                    <span v-if="agency.rc">RC: <span class="font-mono">{{ agency.rc }}</span></span>
                    <span v-if="agency.nif">NIF: <span class="font-mono">{{ agency.nif }}</span></span>
                    <span v-if="agency.bp">BP: <span class="font-mono">{{ agency.bp }}</span></span>
                    <span v-if="agency.nis">NIS: <span class="font-mono">{{ agency.nis }}</span></span>
                  </div>
                </td>
                <td class="px-4 py-3 text-[var(--color-text-secondary)]">
                  <div>{{ agency.phone_1 || '—' }}</div>
                  <div v-if="agency.phone_2" class="text-[11px] text-[var(--color-text-secondary)] mt-0.5">{{ agency.phone_2 }}</div>
                </td>
                <td class="px-4 py-3 text-[var(--color-text-secondary)]">{{ agency.email || '—' }}</td>
                <td v-if="isAdmin" class="px-4 py-3 text-center">
                  <button @click="toggleVisibility(agency)" class="w-7 h-7 rounded-full flex items-center justify-center transition-colors mx-auto"
                    :class="agency.is_visible ? 'bg-emerald-500/10 text-emerald-400' : 'bg-gray-500/10 text-gray-500 hover:text-amber-400 hover:bg-amber-500/10'">
                    {{ agency.is_visible ? '✓' : '✗' }}
                  </button>
                </td>
                <td v-if="isAdmin" class="px-4 py-3 text-center">
                  <div class="flex gap-1.5 justify-center">
                    <button @click="openModal(agency)" class="action-btn action-btn-edit">{{ t('common.edit') }}</button>
                    <button @click="deleteAgency(agency)" class="action-btn action-btn-delete">{{ t('common.delete') }}</button>
                  </div>
                </td>
              </tr>
              <tr v-if="filteredAgencies.length === 0">
                <td :colspan="isAdmin ? 5 : 3" class="px-4 py-12 text-center text-[var(--color-text-secondary)]">
                  {{ t('agencies.noAgencies') }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Modal -->
    <div v-if="isModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
      <div class="bg-[var(--color-surface)] border border-[var(--color-border)] rounded-lg w-full max-w-2xl shadow-2xl max-h-[90vh] overflow-y-auto">
        <div class="p-6 border-b border-[var(--color-border)] flex justify-between items-center">
          <h3 class="text-lg font-bold text-[var(--color-text-primary)]">{{ editingAgency ? t('agencies.editAgency') : t('agencies.addAgency') }}</h3>
          <button @click="isModalOpen = false" class="text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)] text-sm">✕</button>
        </div>
        <form @submit.prevent="submitAgency" class="p-6 space-y-4">
          <p v-if="error" class="text-red-400 text-sm bg-red-400/10 border border-red-400/20 rounded px-3 py-2">{{ error }}</p>

          <div>
            <label class="form-label">{{ t('agencies.companyName') }} <span class="required-asterisk">*</span></label>
            <input type="text" v-model="modalForm.company_name" required class="input-base uppercase" />
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="form-label">{{ t('agencies.phone1') }}</label>
              <input type="tel" v-model="modalForm.phone_1" class="input-base" pattern="\d{10}" maxlength="10" @input="modalForm.phone_1 = modalForm.phone_1.replace(/\D/g, '').slice(0, 10)" />
            </div>
            <div>
              <label class="form-label">{{ t('agencies.phone2') }}</label>
              <input type="tel" v-model="modalForm.phone_2" class="input-base" pattern="\d{10}" maxlength="10" @input="modalForm.phone_2 = modalForm.phone_2.replace(/\D/g, '').slice(0, 10)" />
            </div>
          </div>

          <div>
            <label class="form-label">{{ t('common.email') }}</label>
            <input type="email" v-model="modalForm.email" class="input-base" />
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="form-label">RC</label>
              <input type="text" v-model="modalForm.rc" class="input-base" />
            </div>
            <div>
              <label class="form-label">NIF</label>
              <input type="text" v-model="modalForm.nif" class="input-base" />
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="form-label">BP</label>
              <input type="text" v-model="modalForm.bp" class="input-base" />
            </div>
            <div>
              <label class="form-label">NIS</label>
              <input type="text" v-model="modalForm.nis" class="input-base" />
            </div>
          </div>

          <div class="flex items-center justify-between bg-white/5 p-3 rounded-lg">
            <div>
              <span class="text-sm text-[var(--color-text-primary)]">{{ t('agencies.visibleToAgents') }}</span>
              <p class="text-[11px] text-[var(--color-text-secondary)]">{{ t('agencies.visibleHint') }}</p>
            </div>
            <label class="relative inline-flex items-center cursor-pointer">
              <input type="checkbox" v-model="modalForm.is_visible" class="sr-only peer">
              <div class="w-9 h-5 bg-gray-600 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-[var(--color-primary)]"></div>
            </label>
          </div>

          <div class="flex gap-3 pt-2">
            <button type="button" @click="isModalOpen = false" class="btn-secondary flex-1">{{ t('common.cancel') }}</button>
            <button type="submit" class="btn-primary flex-1">{{ editingAgency ? t('common.saveChanges') : t('agencies.add') }}</button>
          </div>
        </form>
      </div>
    </div>
  </MainLayout>
</template>
