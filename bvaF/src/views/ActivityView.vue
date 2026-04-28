<script setup>
import { useI18n } from '@/composables/useI18n'
import MainLayout from '@/components/layout/MainLayout.vue'
import { ref, onMounted, watch } from 'vue'
import api from '@/services/api'

const activities = ref([])
const { locale, t } = useI18n()
const period = ref('all_time')

const fetchActivities = async () => {
  try {
    const { data } = await api.get('/activity', { params: { period: period.value } })
    activities.value = data.data || data
  } catch (err) {
    console.error('Failed to load activity log', err)
  }
}

onMounted(() => {
  fetchActivities()
})

watch(period, () => {
  fetchActivities()
})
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

      <div class="bg-[var(--color-surface)] border border-gray-200 dark:border-[#1e293b] rounded-lg shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left min-w-[600px]">
            <thead>
              <tr class="border-b border-gray-100 dark:border-[#1e293b]">
                <th class="text-[10px] uppercase tracking-wider text-gray-500 font-bold px-6 py-4">{{ t('activity.user') }}</th>
                <th class="text-[10px] uppercase tracking-wider text-gray-500 font-bold px-6 py-4">{{ t('activity.role') }}</th>
                <th class="text-[10px] uppercase tracking-wider text-gray-500 font-bold px-6 py-4">{{ t('activity.action') }}</th>
                <th class="text-[10px] uppercase tracking-wider text-gray-500 font-bold px-6 py-4">{{ t('activity.module') }}</th>
                <th class="text-[10px] uppercase tracking-wider text-gray-500 font-bold px-6 py-4 text-right">{{ t('activity.time') }}</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-[#1e293b]/50">
              <tr v-for="log in activities" :key="log.id" class="hover:bg-gray-50 dark:hover:bg-white/[0.02] transition-colors">
                <td class="px-6 py-4">
                  <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-full bg-[var(--color-primary)]/10 border border-[var(--color-primary)]/20 flex items-center justify-center text-[10px] font-bold text-[var(--color-primary)] shrink-0">
                      {{ (log.user?.name || 'S').charAt(0).toUpperCase() }}
                    </div>
                    <span class="text-sm font-medium text-[var(--color-text-primary)]">{{ log.user?.name || t('common.system') }}</span>
                  </div>
                </td>
                <td class="px-6 py-4">
                  <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full"
                    :class="{
                      'bg-purple-500/10 text-purple-400': (log.user?.role || 'admin') === 'admin',
                      'bg-blue-500/10 text-blue-400': (log.user?.role || '') === 'agent',
                      'bg-amber-500/10 text-amber-400': (log.user?.role || '') === 'accountant'
                    }">
                    {{ t(`roles.${log.user?.role || 'admin'}`) }}
                  </span>
                </td>
                <td class="px-6 py-4 text-sm text-[var(--color-text-secondary)]">{{ log.action }}</td>
                <td class="px-6 py-4">
                  <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-white/5 dark:bg-white/5 text-[var(--color-text-secondary)] border border-gray-200 dark:border-white/10">{{ log.module }}</span>
                </td>
                <td class="px-6 py-4 text-right">
                  <span class="text-xs text-[var(--color-text-secondary)]">{{ new Date(log.created_at).toLocaleDateString(locale) }}</span>
                  <span class="text-[10px] text-gray-400 dark:text-gray-500 ml-1">{{ new Date(log.created_at).toLocaleTimeString(locale, { hour: '2-digit', minute: '2-digit' }) }}</span>
                </td>
              </tr>
              <tr v-if="activities.length === 0">
                <td colspan="5" class="px-6 py-12 text-center text-sm text-gray-400">{{ t('activity.noLogs') }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </MainLayout>
</template>
