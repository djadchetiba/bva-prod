<script setup>
import { useI18n } from '@/composables/useI18n'
import MainLayout from '@/components/layout/MainLayout.vue'
import { ref, onMounted, watch } from 'vue'
import { useTransactionsStore } from '@/stores/transactions'

const transactionsStore = useTransactionsStore()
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
  transactionsStore.fetchTransactions({ period: newPeriod })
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

const formatCategory = (cat) => {
  const map = {
    client_payment: t('cashflow.clientPayment'),
    supplier_payment: t('cashflow.supplierPayment'),
    expense: t('cashflow.generalExpense'),
    other: transactionType.value === 'cash_in' ? t('cashflow.otherIncome') : t('cashflow.otherExpense'),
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
</script>

<template>
  <MainLayout>
    <div class="space-y-6">
      <div>
        <h2 class="page-title">{{ t('cashflow.title') }}</h2>
        <p class="page-subtitle mt-1">{{ t('cashflow.subtitle') }}</p>
      </div>

      <!-- Record Transaction Panel - Full Width -->
      <div class="bg-[var(--color-surface)] border border-gray-200 dark:border-[#1e293b] rounded-lg shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-100 dark:border-[#1e293b] bg-white/[0.02]">
          <h3 class="text-sm font-bold text-[var(--color-text-primary)] uppercase tracking-wider">{{ t('cashflow.recordMovement') }}</h3>
        </div>
        <form @submit.prevent="submitTransaction" class="p-5 space-y-5">
          <!-- Type Toggle -->
          <div class="flex p-1 bg-white/5 rounded-lg w-full max-w-xs">
            <button 
              type="button"
              @click="transactionType = 'cash_in'"
              class="flex-1 py-2 text-sm font-medium rounded-md transition-all duration-200"
              :class="transactionType === 'cash_in' ? 'bg-green-500/20 text-green-400 shadow-sm border border-green-500/30' : 'text-gray-400 hover:text-white'"
            >
              {{ t('cashflow.cashIn') }}
            </button>
            <button 
              type="button"
              @click="transactionType = 'cash_out'"
              class="flex-1 py-2 text-sm font-medium rounded-md transition-all duration-200"
              :class="transactionType === 'cash_out' ? 'bg-red-500/20 text-red-400 shadow-sm border border-red-500/30' : 'text-gray-400 hover:text-white'"
            >
              {{ t('cashflow.cashOut') }}
            </button>
          </div>

          <!-- Fields Row -->
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
              <label class="form-label">{{ t('common.amount') }} (DZD) <span class="required-asterisk">*</span></label>
              <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                  <span :class="transactionType === 'cash_in' ? 'text-green-400' : 'text-red-400'" class="font-bold">
                    {{ transactionType === 'cash_in' ? '+' : '-' }}
                  </span>
                </div>
                <input type="number" v-model="form.amount" required class="input-base pl-8 h-10" :class="transactionType === 'cash_in' ? 'focus:border-green-500' : 'focus:border-red-500'" />
              </div>
            </div>

            <div>
              <label class="form-label">{{ t('cashflow.category') }} <span class="required-asterisk">*</span></label>
              <select v-model="form.category" required class="input-base h-10 appearance-none cursor-pointer">
                <option value="" disabled>{{ t('cashflow.selectCategory') }}</option>
                <template v-if="transactionType === 'cash_in'">
                  <option value="client_payment">{{ t('cashflow.clientPayment') }}</option>
                  <option value="other">{{ t('cashflow.otherIncome') }}</option>
                </template>
                <template v-else>
                  <option value="supplier_payment">{{ t('cashflow.supplierPayment') }}</option>
                  <option value="expense">{{ t('cashflow.generalExpense') }}</option>
                  <option value="other">{{ t('cashflow.otherExpense') }}</option>
                </template>
              </select>
            </div>

            <div>
              <label class="form-label">{{ t('common.date') }}</label>
              <input type="date" v-model="form.date" class="input-base h-10 text-sm" />
            </div>

            <div>
              <label class="form-label">{{ t('common.notes') }}</label>
              <input type="text" v-model="form.notes" class="input-base h-10 text-sm" />
            </div>
          </div>

          <button type="submit" class="py-2.5 px-8 rounded-lg font-semibold transition-colors text-sm" :class="transactionType === 'cash_in' ? 'bg-green-500 hover:bg-green-400 text-green-950' : 'bg-red-500 hover:bg-red-400 text-red-950'">
            {{ t('cashflow.recordTransaction') }}
          </button>
        </form>
      </div>

      <!-- Transactions Log - Full Width -->
      <div class="bg-[var(--color-surface)] border border-gray-200 dark:border-[#1e293b] rounded-lg shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-100 dark:border-[#1e293b] bg-white/[0.02] flex justify-between items-center">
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
              <tr class="border-b border-gray-100 dark:border-[#1e293b]">
                <th class="text-[10px] uppercase tracking-wider text-gray-500 font-bold px-6 py-4">{{ t('cashflow.categoryRef') }}</th>
                <th class="text-[10px] uppercase tracking-wider text-gray-500 font-bold px-6 py-4">{{ t('cashflow.recordedBy') }}</th>
                <th class="text-[10px] uppercase tracking-wider text-gray-500 font-bold px-6 py-4">{{ t('common.status') }}</th>
                <th class="text-[10px] uppercase tracking-wider text-gray-500 font-bold px-6 py-4 text-right">{{ t('common.amount') }}</th>
                <th class="text-[10px] uppercase tracking-wider text-gray-500 font-bold px-6 py-4 text-right">{{ t('common.date') }}</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-[#1e293b]/50">
              <tr v-for="transaction in transactionsStore.transactions" :key="transaction.id" class="hover:bg-gray-50 dark:hover:bg-white/[0.02] transition-colors" :class="transaction.status === 'pending' ? 'bg-amber-500/5' : ''">
                <td class="px-6 py-4">
                  <div class="flex items-center">
                    <div class="w-8 h-8 rounded flex items-center justify-center mr-3 shrink-0 text-xs font-bold" :class="transaction.type === 'cash_in' ? 'bg-green-500/10 text-green-400' : 'bg-red-500/10 text-red-400'">{{ transaction.type === 'cash_in' ? '+' : '−' }}</div>
                    <div>
                      <p class="text-sm font-medium text-[var(--color-text-primary)]">{{ formatCategory(transaction.category) }}</p>
                      <p v-if="transaction.order_id" class="text-[10px] text-[var(--color-text-secondary)]">{{ t('orders.title') }} #{{ transaction.order_id }}</p>
                    </div>
                  </div>
                </td>
                <td class="px-6 py-4">
                  <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-full bg-[var(--color-primary)]/10 border border-[var(--color-primary)]/20 flex items-center justify-center text-[10px] font-bold text-[var(--color-primary)] shrink-0">{{ transaction.recorded_by?.name?.charAt(0) || 'A' }}</div>
                    <span class="text-sm text-[var(--color-text-secondary)]">{{ transaction.recorded_by?.name || t('common.unknown') }}</span>
                  </div>
                </td>
                <td class="px-6 py-4">
                  <template v-if="transaction.status === 'pending'">
                    <div class="flex items-center gap-1.5">
                      <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-400">{{ t('cashflow.pending') }}</span>
                      <button @click="handleConfirm(transaction.id)" class="px-2 py-0.5 text-[10px] font-bold uppercase rounded bg-green-500/10 text-green-400 hover:bg-green-500/20 transition-colors">✓ {{ t('cashflow.confirm') }}</button>
                      <button @click="handleReject(transaction.id)" class="px-2 py-0.5 text-[10px] font-bold uppercase rounded bg-red-500/10 text-red-400 hover:bg-red-500/20 transition-colors">✕</button>
                    </div>
                  </template>
                  <span v-else class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400">{{ t('cashflow.confirmed') }}</span>
                </td>
                <td class="px-6 py-4 text-right font-bold" :class="transaction.type === 'cash_in' ? 'text-green-400' : 'text-red-400'">
                  {{ transaction.type === 'cash_in' ? '+' : '-' }}{{ formatCurrency(transaction.amount) }}
                </td>
                <td class="px-6 py-4 text-right">
                  <span class="text-xs text-[var(--color-text-secondary)]">{{ new Date(transaction.created_at).toLocaleDateString(locale) }}</span>
                </td>
              </tr>
              <tr v-if="transactionsStore.transactions.length === 0">
                <td colspan="5" class="px-6 py-12 text-center text-sm text-gray-400">{{ t('cashflow.noTransactions') }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </MainLayout>
</template>
