<script setup>
import { useI18n } from '@/composables/useI18n'
import MainLayout from '@/components/layout/MainLayout.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import { ref, onMounted, watch } from 'vue'
import api from '@/services/api'

const activities = ref([])
const { locale, t } = useI18n()
const period = ref('all_time')

const currentPage = ref(1)
const lastPage = ref(1)
const total = ref(0)
const perPage = ref(10)

const formatDate = (dateStr) => {
  if (!dateStr) return ''
  const d = new Date(dateStr)
  const day = String(d.getDate()).padStart(2, '0')
  const month = String(d.getMonth() + 1).padStart(2, '0')
  const year = d.getFullYear()
  return `${day}.${month}.${year}`
}

const formatTime = (dateStr) => {
  if (!dateStr) return ''
  const d = new Date(dateStr)
  return `${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`
}

const fetchActivities = async (page = 1) => {
  try {
    const { data } = await api.get('/activity', { params: { period: period.value, page } })
    activities.value = data.data || data
    if (data.current_page !== undefined) {
      currentPage.value = data.current_page
      lastPage.value = data.last_page
      total.value = data.total
      perPage.value = data.per_page
    }
  } catch (err) {
    console.error('Failed to load activity log', err)
  }
}

onMounted(() => {
  fetchActivities()
})

watch(period, () => {
  fetchActivities(1)
})

const onPageChange = (page) => {
  fetchActivities(page)
}
</script>

<template>
  <MainLayout>
    <div class="space-y-6">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <h2 class="page-title">{{ t('activity.title') }}</h2>
          <p class="page-subtitle mt-1">{{ t('activity.subtitle') }}</p>
        </div>
        <select v-model="period" class="input-base !w-40 ml-4 text-sm py-1.5 appearance-none cursor-pointer">
          <option value="all_time">{{ t('common.allTime') }}</option>
          <option value="daily">{{ t('common.today') }}</option>
          <option value="weekly">{{ t('common.thisWeek') }}</option>
          <option value="monthly">{{ t('common.thisMonth') }}</option>
          <option value="yearly">{{ t('common.thisYear') }}</option>
        </select>
      </div>

      <div class="bg-[var(--color-surface)] border border-[var(--color-border)] rounded-lg shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left min-w-[600px]">
            <thead>
              <tr class="border-b border-[var(--color-border)]">
                <th class="table-header">{{ t('activity.user') }}</th>
                <th class="table-header">{{ t('activity.role') }}</th>
                <th class="table-header">{{ t('activity.action') }}</th>
                <th class="table-header">{{ t('activity.module') }}</th>
                <th class="table-header text-right">{{ t('activity.time') }}</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[var(--color-border)]">
              <tr v-for="log in activities" :key="log.id" class="hover:bg-white/[0.02] transition-colors">
                <td class="table-cell">
                  <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-full bg-[var(--color-primary)]/10 border border-[var(--color-primary)]/20 flex items-center justify-center text-[10px] font-bold text-[var(--color-primary)] shrink-0">
                      {{ (log.user?.name || 'S').charAt(0).toUpperCase() }}
                    </div>
                    <span class="text-sm font-medium text-[var(--color-text-primary)]">{{ log.user?.name || t('common.system') }}</span>
                  </div>
                </td>
                <td class="table-cell">
                  <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full"
                    :class="{
                      'bg-purple-500/10 text-purple-400': (log.user?.role || 'admin') === 'admin',
                      'bg-blue-500/10 text-blue-400': (log.user?.role || '') === 'agent',
                      'bg-amber-500/10 text-amber-400': (log.user?.role || '') === 'accountant'
                    }">
                    {{ t(`roles.${log.user?.role || 'admin'}`) }}
                  </span>
                </td>
                <td class="table-cell text-[var(--color-text-secondary)]">{{ log.action }}</td>
                <td class="table-cell">
                  <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-white/5 text-[var(--color-text-secondary)] border border-[var(--color-border)]">{{ log.module }}</span>
                </td>
                <td class="table-cell text-right">
                  <span class="text-xs text-[var(--color-text-secondary)]">{{ formatDate(log.created_at) }}</span>
                  <span class="text-[10px] text-[var(--color-text-secondary)] ml-1">{{ formatTime(log.created_at) }}</span>
                </td>
              </tr>
              <tr v-if="activities.length === 0">
                <td colspan="5" class="table-cell text-center text-[var(--color-text-secondary)]">{{ t('activity.noLogs') }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <PaginationBar
          :current-page="currentPage"
          :last-page="lastPage"
          :total="total"
          :per-page="perPage"
          @change="onPageChange"
        />
      </div>
    </div>
  </MainLayout>
</template>
