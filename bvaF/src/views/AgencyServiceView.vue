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

const service = ref(null)
const agency = ref(null)
const loading = ref(true)
const error = ref('')

const agencyId = computed(() => route.params.agencyId)
const serviceId = computed(() => route.params.serviceId)

onMounted(async () => { await fetchData() })

const fetchData = async () => {
  loading.value = true; error.value = ''
  try {
    const [serviceRes, agencyRes] = await Promise.all([
      api.get(`/agencies/${agencyId.value}/services/${serviceId.value}`),
      api.get(`/agencies/${agencyId.value}`),
    ])
    service.value = serviceRes.data
    agency.value = agencyRes.data
  } catch (err) {
    error.value = err?.response?.data?.message || 'Failed to load service data.'
  } finally { loading.value = false }
}

const formatCurrency = (amount) => new Intl.NumberFormat('fr-DZ', { style: 'currency', currency: 'DZD', maximumFractionDigits: 0 }).format(amount)

const getStatusClass = (s) => s === 'in_progress' ? 'bg-blue-500/10 text-blue-400 border border-blue-500/20' : s === 'completed' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-gray-500/10 text-gray-400 border border-gray-500/20'
const getStatusDotClass = (s) => s === 'in_progress' ? 'bg-blue-400' : s === 'completed' ? 'bg-emerald-400' : 'bg-gray-400'
const formatStatus = (s) => t(`agencies.status_${s}`) || s
const getDirectionLabel = (d) => d === 'buy' ? t('agencies.buy') : t('agencies.sell')
const getDirectionClass = (d) => d === 'buy' ? 'bg-amber-500/10 text-amber-400' : 'bg-emerald-500/10 text-emerald-400'
const formatDate = (d) => d ? new Date(d).toLocaleDateString('fr-DZ', { year: 'numeric', month: 'short', day: 'numeric' }) : '—'
</script>

<template>
  <MainLayout>
    <div class="space-y-6">
      <div v-if="loading" class="text-center py-12 text-[var(--color-text-secondary)]">{{ t('common.loading') }}</div>
      <div v-else-if="error" class="card-base p-5 text-red-400 bg-red-400/10">{{ error }}</div>

      <template v-else-if="service && agency">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
          <div>
            <button @click="router.push(`/agencies/${agencyId}`)" class="text-sm text-[var(--color-text-secondary)] hover:text-[var(--color-primary)] mb-2">← {{ t('agencies.backToAgencies') }}</button>
            <h2 class="page-title">{{ service.sub_service?.name || '—' }}</h2>
            <p class="page-subtitle mt-1">{{ agency.company_name }}</p>
          </div>
          <div class="flex items-center gap-3">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider" :class="getStatusClass(service.status)">
              <span class="w-1.5 h-1.5 rounded-full" :class="getStatusDotClass(service.status)"></span>
              {{ formatStatus(service.status) }}
            </span>
            <span class="badge" :class="getDirectionClass(service.direction)">{{ getDirectionLabel(service.direction) }}</span>
          </div>
        </div>

        <!-- Service Info -->
        <div class="card-base p-6">
          <h3 class="text-xs font-bold uppercase tracking-wider text-[var(--color-text-secondary)] mb-4">{{ t('agencies.deals') }}</h3>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
            <div class="bg-white/5 rounded-lg p-4 border border-[var(--color-border)]">
              <span class="text-xs font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">{{ t('agencies.subService') }}</span>
              <p class="text-lg font-bold text-[var(--color-text-primary)] mt-1">{{ service.sub_service?.name || '—' }}</p>
            </div>
            <div v-if="isAdmin" class="bg-white/5 rounded-lg p-4 border border-[var(--color-border)]">
              <span class="text-xs font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">{{ t('agencies.price') }}</span>
              <p class="font-extrabold uppercase text-[16px] text-[var(--color-text-primary)] mt-1">{{ formatCurrency(service.sub_service?.price || 0) }}</p>
            </div>
            <div class="bg-white/5 rounded-lg p-4 border border-[var(--color-border)]">
              <span class="text-xs font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">{{ t('agencies.direction') }}</span>
              <p class="text-lg font-bold mt-1" :class="service.direction === 'buy' ? 'text-amber-400' : 'text-emerald-400'">{{ getDirectionLabel(service.direction) }}</p>
            </div>
          </div>
        </div>

        <!-- Notes -->
        <div v-if="service.notes" class="card-base p-6">
          <h3 class="text-xs font-bold uppercase tracking-wider text-[var(--color-text-secondary)] mb-3">{{ t('common.notes') }}</h3>
          <p class="text-sm text-[var(--color-text-primary)] whitespace-pre-wrap">{{ service.notes }}</p>
        </div>

        <!-- Transaction Info -->
        <div v-if="isAdmin && service.transaction" class="card-base p-6">
          <h3 class="text-xs font-bold uppercase tracking-wider text-[var(--color-text-secondary)] mb-4">{{ t('cashflow.title') }}</h3>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="bg-white/5 rounded-lg p-4 border border-[var(--color-border)]">
              <span class="text-xs font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">{{ t('common.amount') }}</span>
              <p class="font-extrabold uppercase text-[16px] mt-1" :class="service.transaction.type === 'cash_in' ? 'text-emerald-400' : 'text-amber-400'">
                {{ service.transaction.type === 'cash_in' ? '+' : '−' }}{{ formatCurrency(service.transaction.amount) }}
              </p>
            </div>
            <div class="bg-white/5 rounded-lg p-4 border border-[var(--color-border)]">
              <span class="text-xs font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">{{ t('cashflow.category') }}</span>
              <p class="text-lg font-bold text-[var(--color-text-primary)] mt-1">{{ t(`cashflow.${service.transaction.category}`) || service.transaction.category }}</p>
            </div>
            <div class="bg-white/5 rounded-lg p-4 border border-[var(--color-border)]">
              <span class="text-xs font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">{{ t('common.date') }}</span>
              <p class="text-lg font-bold text-[var(--color-text-primary)] mt-1">{{ formatDate(service.transaction.date) }}</p>
            </div>
            <div class="bg-white/5 rounded-lg p-4 border border-[var(--color-border)]">
              <span class="text-xs font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">{{ t('common.status') }}</span>
              <p class="text-lg font-bold mt-1" :class="service.transaction.status === 'confirmed' ? 'text-emerald-400' : 'text-amber-400'">{{ service.transaction.status === 'confirmed' ? t('cashflow.confirmed') : t('cashflow.pending') }}</p>
            </div>
          </div>
          <div v-if="service.transaction.notes" class="mt-4 pt-4 border-t border-[var(--color-border)]">
            <span class="text-xs font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">{{ t('common.notes') }}</span>
            <p class="text-sm text-[var(--color-text-primary)] mt-1 whitespace-pre-wrap">{{ service.transaction.notes }}</p>
          </div>
        </div>
      </template>
    </div>
  </MainLayout>
</template>
