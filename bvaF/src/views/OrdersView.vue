<script setup>
import { useI18n } from '@/composables/useI18n'
import { useCountryFlag } from '@/composables/useCountryFlag'
import MainLayout from '@/components/layout/MainLayout.vue'
import { ref, onMounted, computed, watch } from 'vue'
import { useOrdersStore } from '@/stores/orders'
import { useAuthStore } from '@/stores/auth'
import { useRoute } from 'vue-router'

const ordersStore = useOrdersStore()
const auth = useAuthStore()
const route = useRoute()
const { locale, t } = useI18n()
const { formatServiceNameWithFlag } = useCountryFlag()

const filters = ref({
  payment_status: 'all',
  search: ''
})

const tabs = ['all', 'paid', 'deposit', 'pending', 'canceled']

const fetchOrders = async () => {
  const params = {}
  if (filters.value.payment_status !== 'all') {
    params.payment_status = filters.value.payment_status
    if (params.payment_status === 'pending') params.payment_status = 'no_payment'
  }
  await ordersStore.fetchOrders(params)
}

onMounted(() => {
  // Read search from URL query if navigated from topbar
  if (route.query.search) {
    filters.value.search = route.query.search
  }
  fetchOrders()
})

watch(() => filters.value.payment_status, () => {
  fetchOrders()
})

const filteredOrders = computed(() => {
  let list = ordersStore.orders || []
  if (filters.value.search) {
    const s = filters.value.search.toLowerCase()
    list = list.filter(o => 
      String(o.id).toLowerCase().includes(s) || 
      (o.agent && o.agent.name && o.agent.name.toLowerCase().includes(s)) ||
      (o.service && o.service.name && o.service.name.toLowerCase().includes(s)) ||
      o.order_members?.some(m => `${m.first_name} ${m.last_name}`.toLowerCase().includes(s))
    )
  }
  return list
})

const formatCurrency = (amount) => {
  return Math.round(amount || 0) + ' DZD'
}

const getStatusClass = (status) => {
  const map = {
    paid: 'bg-green-500/10 text-green-400 border border-green-500/20',
    deposit: 'bg-amber-500/10 text-amber-400 border border-amber-500/20',
    no_payment: 'bg-gray-500/10 text-gray-300 border border-gray-500/20',
    canceled: 'bg-red-500/10 text-red-400 border border-red-500/20'
  }
  return map[status] || map.no_payment
}

const formatStatus = (status) => {
  if (!status) return ''
  return t(`status.${status}`)
}

const getMainClient = (order) => {
  if (!order.order_members || order.order_members.length === 0) return t('common.unknown')
  const main = order.order_members.find(m => m.is_main) || order.order_members[0]
  return `${main.first_name} ${main.last_name}`
}
</script>

<template>
  <MainLayout>
    <div class="space-y-6">
      <!-- Header Area -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <h2 class="page-title">{{ t('orders.title') }}</h2>
          <p class="page-subtitle mt-1">{{ t('orders.subtitle') }}</p>
        </div>
        <div class="flex items-center gap-3">
          <router-link v-if="auth.role !== 'accountant'" to="/orders/new" class="btn-primary flex items-center gap-2">{{ t('orders.newOrder') }}
          </router-link>
        </div>
      </div>

      <!-- Filters & Tabs -->
      <div class="card-base p-0 flex flex-col sm:flex-row sm:items-center justify-between border-b-0 rounded-b-none">
        <div class="flex overflow-x-auto p-2">
          <button
            v-for="tab in tabs"
            :key="tab"
            @click="filters.payment_status = tab"
            class="px-4 py-2 rounded-lg text-sm font-medium transition-colors whitespace-nowrap"
            :class="filters.payment_status === tab ? 'bg-white/10 text-[var(--color-text-primary)]' : 'text-gray-400 hover:text-white hover:bg-white/5'"
          >
            {{ t(`orders.tabs.${tab}`) }}
          </button>
        </div>
        <div class="p-3 border-t border-white/5 sm:border-t-0 sm:border-l sm:w-72">
          <div class="relative">
            <input type="text" v-model="filters.search" :placeholder="t('orders.searchPlaceholder')" class="input-base h-9 text-sm px-3" />
          </div>
        </div>
      </div>

      <!-- Table -->
      <div class="card-base p-0 overflow-hidden rounded-t-none border-t-0">
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse min-w-[700px]">
            <thead>
              <tr>
                <th class="table-header text-left">{{ t('dashboard.client') }}</th>
                <th class="table-header text-left">{{ t('common.service') }}</th>
                <th class="table-header text-left">{{ t('orders.agent') }}</th>
                <th class="table-header text-left">{{ t('common.status') }}</th>
                <th class="table-header text-right">{{ t('common.amount') }}</th>
                <th class="table-header text-right">{{ t('orders.date') }}</th>
                <th v-if="auth.role !== 'accountant'" class="table-header text-left">{{ t('common.actions') }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="order in filteredOrders" :key="order.id" class="table-row group">
                <td class="table-cell font-medium text-[var(--color-primary)]">
                  <router-link v-if="auth.role !== 'accountant'" :to="`/orders/${order.id}`" class="order-link">{{ getMainClient(order) }}</router-link>
                  <span v-else>{{ getMainClient(order) }}</span>
                </td>
                <td class="table-cell">
                  <span class="flex items-center text-sm text-[var(--color-text-secondary)]">
                    <div class="w-1.5 h-1.5 rounded-full bg-blue-500 mr-2"></div>
                    {{ order.service ? formatServiceNameWithFlag(order.service.name) : t('common.unknown') }}
                  </span>
                </td>
                <td class="table-cell text-sm text-[var(--color-text-secondary)]">{{ order.agent ? order.agent.name : '' }}</td>
                <td class="table-cell">
                  <span class="badge" :class="getStatusClass(order.payment_status)">
                    {{ formatStatus(order.payment_status) }}
                  </span>
                </td>
                <td class="table-cell text-right font-medium text-[var(--color-text-primary)]">{{ formatCurrency(order.total_amount) }}</td>
                <td class="table-cell text-right text-sm text-[var(--color-text-secondary)]">{{ new Date(order.created_at).toLocaleDateString(locale) }}</td>
                <td v-if="auth.role !== 'accountant'" class="table-cell">
                  <router-link :to="`/orders/${order.id}`" class="text-xs font-medium text-[var(--color-text-secondary)] hover:text-[var(--color-primary)] transition-colors">{{ t('orders.view') }} →</router-link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </MainLayout>
</template>
