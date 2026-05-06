<script setup>
import { useI18n } from '@/composables/useI18n'
import MainLayout from '@/components/layout/MainLayout.vue'
import { ref, onMounted, watch } from 'vue'
import { Bar } from 'vue-chartjs'
import { Chart as ChartJS, Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale } from 'chart.js'
import api from '@/services/api'

ChartJS.register(Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale)
const { t } = useI18n()

const chartData = ref({
  labels: [],
  datasets: [{
    label: t('reports.clientCount'),
    data: [],
    backgroundColor: [
      'rgba(45, 212, 191, 0.8)',
      'rgba(59, 130, 246, 0.8)',
      'rgba(245, 158, 11, 0.8)',
      'rgba(168, 85, 247, 0.8)'
    ],
    borderWidth: 0,
    borderRadius: 4
  }]
})

const chartOptions = ref({
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { display: false }
  },
  scales: {
    y: {
      grid: { color: 'rgba(150,150,150,0.15)' },
      ticks: { color: 'rgba(150,150,150,0.7)' }
    },
    x: {
      grid: { display: false },
      ticks: { color: 'rgba(150,150,150,0.7)' }
    }
  }
})

const serviceStats = ref([])
const period = ref('all_time')

const fetchReports = async () => {
  try {
    const { data } = await api.get('/reports/services-breakdown', { params: { period: period.value } })
    serviceStats.value = data || []
    chartData.value = {
      labels: data.map(s => s.service_name || s.name),
      datasets: [{
        label: t('reports.clientCount'),
        data: data.map(s => s.count),
        backgroundColor: [
          'rgba(45, 212, 191, 0.8)',
          'rgba(59, 130, 246, 0.8)',
          'rgba(245, 158, 11, 0.8)',
          'rgba(168, 85, 247, 0.8)'
        ],
        borderWidth: 0,
        borderRadius: 4
      }]
    }
  } catch (err) {
    console.error('Failed to load reports', err)
  }
}

onMounted(() => {
  fetchReports()
})

watch(period, () => {
  fetchReports()
})
</script>

<template>
  <MainLayout>
    <div class="space-y-6">
      <div class="flex items-center justify-between">
        <div>
          <h2 class="page-title">{{ t('reports.title') }}</h2>
          <p class="page-subtitle mt-1">{{ t('reports.subtitle') }}</p>
        </div>
        <select v-model="period" class="input-base w-40 text-sm py-1.5 appearance-none cursor-pointer">
          <option value="all_time">{{ t('common.allTime') }}</option>
          <option value="daily">{{ t('common.today') }}</option>
          <option value="weekly">{{ t('common.thisWeek') }}</option>
          <option value="monthly">{{ t('common.thisMonth') }}</option>
          <option value="yearly">{{ t('common.thisYear') }}</option>
        </select>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 card-base p-5">
          <h3 class="text-lg font-bold text-[var(--color-text-primary)] mb-6">{{ t('reports.clientsPerService') }}</h3>
          <div class="h-80">
            <Bar :data="chartData" :options="chartOptions" />
          </div>
        </div>

        <div class="card-base p-0 overflow-hidden flex flex-col">
          <div class="p-6 border-b border-[var(--color-border)]">
            <h3 class="text-lg font-bold text-[var(--color-text-primary)]">{{ t('reports.serviceBreakdown') }}</h3>
          </div>
          <div class="flex-1 overflow-y-auto">
            <table class="w-full text-left">
              <thead>
                <tr>
                  <th class="table-header">{{ t('common.service') }}</th>
                  <th class="table-header text-right">{{ t('reports.clients') }}</th>
                  <th class="table-header text-right">%</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-white/5">
                <tr v-for="stat in serviceStats" :key="stat.service_name || stat.name" class="table-row">
                  <td class="table-cell">
                    <span class="flex items-center text-sm font-medium text-[var(--color-text-primary)]">
                      <div class="w-2 h-2 rounded-full mr-2" :class="{
                        'bg-[var(--color-primary)]': stat.percentage > 40,
                        'bg-blue-500': stat.percentage <= 40 && stat.percentage > 20,
                        'bg-amber-500': stat.percentage <= 20 && stat.percentage > 10,
                        'bg-purple-500': stat.percentage <= 10
                      }"></div>
                      {{ stat.service_name || stat.name }}
                    </span>
                  </td>
                  <td class="table-cell text-right text-[var(--color-text-secondary)] font-medium">{{ stat.count }}</td>
                  <td class="table-cell text-right">
                    <span class="badge bg-[var(--color-surface-2)]/20 text-[var(--color-text-secondary)]">{{ stat.percentage }}%</span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </MainLayout>
</template>
