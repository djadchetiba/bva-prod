<script setup>
import { useI18n } from '@/composables/useI18n'
import MainLayout from '@/components/layout/MainLayout.vue'
import { ref, onMounted, watch, computed } from 'vue'
import { useTransactionsStore } from '@/stores/transactions'
import { useAuthStore } from '@/stores/auth'
import PaginationBar from '@/components/PaginationBar.vue'

const transactionsStore = useTransactionsStore()
const auth = useAuthStore()
const { locale, t } = useI18n()
const period = ref('all_time')

const transactionType = ref('cash_in')
const form = ref({
  amount: null,
  category: '',
  date: new Date().toISOString().split('T')[0],

  notes: ''
})

onMounted(() => {
  transactionsStore.fetchTransactions({ period: period.value })
})

watch(period, (newPeriod) => {
  transactionsStore.fetchTransactions({ period: newPeriod, page: 1 })
})

const submitTransaction = async () => {
  try {
    const payload = {
      ...form.value,
      type: transactionType.value
    }
    await transactionsStore.createTransaction(payload)
    // reset form
    form.value.amount = null
    form.value.notes = ''

  } catch (err) {
    console.error('Failed to create transaction', err)
  }
}

const formatCurrency = (amount) => {
  return Math.round(amount || 0) + ' DZD'
}

const formatDate = (dateStr) => {
  if (!dateStr) return ''
  const d = new Date(dateStr)
  const day = String(d.getDate()).padStart(2, '0')
  const month = String(d.getMonth() + 1).padStart(2, '0')
  const year = d.getFullYear()
  return `${day}.${month}.${year}`
}

const formatCategory = (cat) => {
  const map = {
    client_payment: t('cashflow.clientPayment'),
    supplier_payment: t('cashflow.supplierPayment'),
    expense: t('cashflow.generalExpense'),
    other: transactionType.value === 'cash_in' ? t('cashflow.otherIncome') : t('cashflow.otherExpense'),
    agency_buy: t('cashflow.agencyBuy'),
    agency_sell: t('cashflow.agencySell'),
  }
  return map[cat] || t('common.unknown')
}

const handleConfirm = async (id) => {
  try {
    await transactionsStore.confirmTransaction(id)
  } catch (err) {
    console.error('Failed to confirm', err)
  }
}

const handleReject = async (id) => {
  if (!confirm(t('cashflow.rejectConfirm'))) return
  try {
    await transactionsStore.rejectTransaction(id)
  } catch (err) {
    console.error('Failed to reject', err)
  }
}

const onPageChange = (page) => {
  transactionsStore.fetchTransactions({ period: period.value, page })
}

const getRecordedByName = (transaction) => {
  // Backend returns 'recorder' relationship, not 'recorded_by'
  if (transaction.recorder?.name) {
    return transaction.recorder.name
  }
  // Fallback to current user if recorder is not available
  if (auth.user?.name) {
    return auth.user.name
  }
  return t('common.unknown')
}
</script>

<template>
  <MainLayout>
    <div class="space-y-6">
      <div>
        <h2 class="page-title">{{ t('cashflow.title') }}</h2>
        <p class="page-subtitle mt-1">{{ t('cashflow.subtitle') }}</p>
      </div>

      <!-- Record Transaction Panel - Full Width -->
      <div class="bg-[var(--color-surface)] border border-[var(--color-border)] rounded-lg shadow-sm overflow-hidden">
        <div class="p-5 border-b border-[var(--color-border)] bg-white/[0.02]">
          <h3 class="text-sm font-bold text-[var(--color-text-primary)] uppercase tracking-wider">{{ t('cashflow.recordMovement') }}</h3>
        </div>
        <form @submit.prevent="submitTransaction" class="p-5 space-y-5">
          <!-- Type Toggle -->
          <div class="flex p-1 bg-[var(--color-surface-2)] rounded-lg w-full max-w-xs">
            <button 
              type="button"
              @click="transactionType = 'cash_in'"
              class="flex-1 py-2 text-sm font-medium rounded-md transition-all duration-200"
              :class="transactionType === 'cash_in' ? 'bg-green-500/20 text-green-400 shadow-sm border border-green-500/30' : 'text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)]'"
            >
              {{ t('cashflow.cashIn') }}
            </button>
            <button 
              type="button"
              @click="transactionType = 'cash_out'"
              class="flex-1 py-2 text-sm font-medium rounded-md transition-all duration-200"
              :class="transactionType === 'cash_out' ? 'bg-red-500/20 text-red-400 shadow-sm border border-red-500/30' : 'text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)]'"
            >
              {{ t('cashflow.cashOut') }}
            </button>
          </div>

          <!-- Fields Row -->
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
              <label class="form-label">{{ t('common.amount') }} <span class="required-asterisk">*</span></label>
              <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                  <span :class="transactionType === 'cash_in' ? 'text-green-400' : 'text-red-400'" class="font-bold">
                    {{ transactionType === 'cash_in' ? '+' : '-' }}
                  </span>
                </div>
                <input type="number" v-model="form.amount" required class="input-base pl-8" :class="transactionType === 'cash_in' ? 'focus:border-green-500' : 'focus:border-red-500'" />
              </div>
            </div>

            <div>
              <label class="form-label">{{ t('cashflow.category') }} <span class="required-asterisk">*</span></label>
              <select v-model="form.category" required class="input-base">
                  <option value="" disabled>{{ t('cashflow.selectCategory') }}</option>
                  <option v-if="transactionType === 'cash_in'" value="client_payment">{{ t('cashflow.clientPayment') }}</option>
                  <option v-if="transactionType === 'cash_in'" value="other">{{ t('cashflow.otherIncome') }}</option>
                  <option v-if="transactionType !== 'cash_in'" value="supplier_payment">{{ t('cashflow.supplierPayment') }}</option>
                  <option v-if="transactionType !== 'cash_in'" value="expense">{{ t('cashflow.generalExpense') }}</option>
                  <option v-if="transactionType !== 'cash_in'" value="other">{{ t('cashflow.otherExpense') }}</option>
              </select>
            </div>

            <div>
              <label class="form-label">{{ t('common.date') }}</label>
              <input type="date" v-model="form.date" class="input-base text-sm" />
            </div>

            <div>
              <label class="form-label">{{ t('common.notes') }}</label>
              <input type="text" v-model="form.notes" class="input-base text-sm" />
            </div>
          </div>

          <button type="submit" class="py-2.5 px-8 rounded-lg font-semibold transition-colors text-sm" :class="transactionType === 'cash_in' ? 'bg-green-500 hover:bg-green-400 text-green-950' : 'bg-red-500 hover:bg-red-400 text-red-950'">
            {{ t('cashflow.recordTransaction') }}
          </button>
        </form>
      </div>

      <!-- Transactions Log - Full Width -->
      <div class="bg-[var(--color-surface)] border border-[var(--color-border)] rounded-lg shadow-sm overflow-hidden">
        <div class="p-5 border-b border-[var(--color-border)] bg-white/[0.02] flex justify-between items-center">
          <h3 class="text-sm font-bold text-[var(--color-text-primary)] uppercase tracking-wider">{{ t('cashflow.transactionsLog') }}</h3>
          <select v-model="period" class="input-base !w-40 ml-4 text-sm py-1.5 appearance-none cursor-pointer">
            <option value="all_time">{{ t('common.allTime') }}</option>
            <option value="daily">{{ t('common.today') }}</option>
            <option value="weekly">{{ t('common.thisWeek') }}</option>
            <option value="monthly">{{ t('common.thisMonth') }}</option>
            <option value="yearly">{{ t('common.thisYear') }}</option>
          </select>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left min-w-[700px]">
            <thead>
              <tr class="border-b border-[var(--color-border)]">
                <th class="table-header">{{ t('cashflow.categoryRef') }}</th>
                <th class="table-header">{{ t('cashflow.recordedBy') }}</th>
                <th class="table-header">{{ t('common.status') }}</th>
                <th class="table-header text-right">{{ t('common.amount') }}</th>
                <th class="table-header text-right">{{ t('common.date') }}</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[var(--color-border)]">
              <tr v-for="transaction in transactionsStore.transactions" :key="transaction.id" class="hover:bg-white/[0.02] transition-colors" :class="transaction.status === 'pending' ? 'bg-amber-500/5' : ''">
                <td class="table-cell">
                  <div class="flex items-center">
                    <div class="w-8 h-8 rounded flex items-center justify-center mr-3 shrink-0 text-xs font-bold" :class="transaction.type === 'cash_in' ? 'bg-green-500/10 text-green-400' : 'bg-red-500/10 text-red-400'">{{ transaction.type === 'cash_in' ? '+' : '−' }}</div>
                    <div>
                      <p class="text-sm font-medium text-[var(--color-text-primary)]">{{ formatCategory(transaction.category) }}</p>
                      <p v-if="transaction.order_id" class="text-[10px] text-[var(--color-text-secondary)]">{{ t('clients.title') }} #{{ transaction.order_id }}</p>
                      <p v-if="transaction.agency_service_id && transaction.agency_service" class="text-[10px] text-[var(--color-text-secondary)]">{{ transaction.agency_service.agency?.company_name || '' }} — {{ transaction.agency_service.sub_service?.name || '' }}</p>
                    </div>
                  </div>
                </td>
                <td class="table-cell">
                  <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-full bg-[var(--color-primary)]/10 border border-[var(--color-primary)]/20 flex items-center justify-center text-[10px] font-bold text-[var(--color-primary)] shrink-0">{{ getRecordedByName(transaction).charAt(0) || 'A' }}</div>
                    <span class="text-sm text-[var(--color-text-secondary)]">{{ getRecordedByName(transaction) }}</span>
                  </div>
                </td>
                <td class="table-cell">
                  <template v-if="transaction.status === 'pending'">
                    <div class="flex items-center gap-1.5">
                      <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-400">{{ t('cashflow.pending') }}</span>
                      <button @click="handleConfirm(transaction.id)" class="px-2 py-0.5 text-[10px] font-bold uppercase rounded bg-green-500/10 text-green-400 hover:bg-green-500/20 transition-colors">✓ {{ t('cashflow.confirm') }}</button>
                      <button @click="handleReject(transaction.id)" class="px-2 py-0.5 text-[10px] font-bold uppercase rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors">✕</button>
                    </div>
                  </template>
                  <span v-else class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400">{{ t('cashflow.confirmed') }}</span>
                </td>
                <td class="table-cell text-right font-extrabold uppercase text-[15px]" :class="transaction.type === 'cash_in' ? 'text-green-400' : 'text-red-400'">
                  {{ transaction.type === 'cash_in' ? '+' : '-' }}{{ formatCurrency(transaction.amount) }}
                </td>
                <td class="table-cell text-right">
                  <span class="text-xs text-[var(--color-text-secondary)]">{{ formatDate(transaction.created_at) }}</span>
                </td>
              </tr>
              <tr v-if="transactionsStore.transactions.length === 0">
                <td colspan="5" class="table-cell text-center text-[var(--color-text-secondary)]">{{ t('cashflow.noTransactions') }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <PaginationBar
          :current-page="transactionsStore.currentPage"
          :last-page="transactionsStore.lastPage"
          :total="transactionsStore.total"
          :per-page="transactionsStore.perPage"
          @change="onPageChange"
        />
      </div>
    </div>
  </MainLayout>
</template>
