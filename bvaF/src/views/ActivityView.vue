<script setup>
import MainLayout from '@/components/layout/MainLayout.vue'
import { ref, onMounted } from 'vue'
import api from '@/services/api'

const activities = ref([])

onMounted(async () => {
  try {
    const { data } = await api.get('/activity')
    activities.value = data.data || data
  } catch (err) {
    console.error('Failed to load activity log', err)
  }
})
</script>

<template>
  <MainLayout>
    <div class="space-y-6">
      <div>
        <h2 class="text-2xl font-bold text-white">Activity Log</h2>
        <p class="text-gray-400 text-sm mt-1">Audit trail of system actions.</p>
      </div>

      <div class="card-base p-0 overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left">
            <thead>
              <tr>
                <th class="table-header">User</th>
                <th class="table-header">Role</th>
                <th class="table-header">Action</th>
                <th class="table-header">Module</th>
                <th class="table-header text-right">Time</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-white/5">
              <tr v-for="log in activities" :key="log.id" class="table-row">
                <td class="table-cell font-medium text-[var(--color-text-primary)]">{{ log.user?.name || 'System' }}</td>
                <td class="table-cell text-sm text-[var(--color-text-secondary)] uppercase tracking-wider">{{ log.user?.role || 'admin' }}</td>
                <td class="table-cell text-[var(--color-text-secondary)]">{{ log.action }}</td>
                <td class="table-cell">
                  <span class="badge bg-white/5 text-[var(--color-text-secondary)]">{{ log.module }}</span>
                </td>
                <td class="table-cell text-right text-sm text-[var(--color-text-secondary)]">{{ new Date(log.created_at).toLocaleString() }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </MainLayout>
</template>
