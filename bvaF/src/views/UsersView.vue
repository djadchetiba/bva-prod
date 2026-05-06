<script setup>
import { useI18n } from '@/composables/useI18n'
import MainLayout from '@/components/layout/MainLayout.vue'
import { ref, onMounted, computed } from 'vue'
import api from '@/services/api'

const users = ref([])
const { t } = useI18n()
const isModalOpen = ref(false)
const editingUser = ref(null)
const error = ref('')
const searchQuery = ref('')
const showPassword = ref(false)

const form = ref({ name: '', email: '', password: '', role: 'agent', status: 'active', can_edit_after_lock: false })

const loadUsers = async () => {
  try {
    const { data } = await api.get('/users')
    users.value = data.data || data
  } catch (err) {
    console.error('Failed to load users', err)
  }
}

onMounted(loadUsers)

const filteredUsers = computed(() => {
  if (!searchQuery.value) return users.value
  const q = searchQuery.value.toLowerCase()
  return users.value.filter(u => 
    u.name.toLowerCase().includes(q) || 
    u.email.toLowerCase().includes(q) ||
    u.role.toLowerCase().includes(q)
  )
})

const openCreate = () => {
  editingUser.value = null
  form.value = { name: '', email: '', password: '', role: 'agent', status: 'active', can_edit_after_lock: false }
  error.value = ''
  isModalOpen.value = true
}

const openEdit = (user) => {
  editingUser.value = user
  form.value = { name: user.name, email: user.email, password: '', role: user.role, status: user.status, can_edit_after_lock: !!user.can_edit_after_lock }
  error.value = ''
  isModalOpen.value = true
}

const submitUser = async () => {
  try {
    error.value = ''
    const payload = { ...form.value }
    if (!payload.password) delete payload.password
    if (editingUser.value) {
      await api.put(`/users/${editingUser.value.id}`, payload)
    } else {
      await api.post('/users', payload)
    }
    isModalOpen.value = false
    await loadUsers()
  } catch (err) {
    error.value = err?.response?.data?.message || t('users.saveFailed')
  }
}

const deleteUser = async (user) => {
  if (!confirm(t('users.deleteConfirm', { name: user.name }))) return
  try {
    await api.delete(`/users/${user.id}`)
    await loadUsers()
  } catch (err) {
    alert(err?.response?.data?.message || t('users.deleteFailed'))
  }
}

const toggleStatus = async (user) => {
  const newStatus = user.status === 'active' ? 'inactive' : 'active'
  try {
    await api.put(`/users/${user.id}`, { status: newStatus })
    user.status = newStatus
  } catch (err) {
    alert(t('users.updateStatusFailed'))
  }
}
</script>

<template>
  <MainLayout>
    <div class="space-y-6">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <h2 class="page-title">{{ t('users.title') }}</h2>
          <p class="page-subtitle mt-1">{{ t('users.subtitle') }}</p>
        </div>
        <div class="flex items-center gap-3">
          <div class="relative w-full sm:w-64">
            <input type="text" v-model="searchQuery" :placeholder="t('users.searchPlaceholder')" class="input-base h-9 text-sm px-3" />
          </div>
          <button @click="openCreate" class="btn-primary flex items-center">{{ t('users.addUser') }}
          </button>
        </div>
      </div>

      <!-- Table -->
      <div class="card-base p-0 overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse min-w-[600px]">
            <thead>
              <tr>
                <th class="table-header text-left">{{ t('common.name') }}</th>
                <th class="table-header text-left">{{ t('common.email') }}</th>
                <th class="table-header text-left">{{ t('common.role') }}</th>
                <th class="table-header text-left">{{ t('common.status') }}</th>
                <th class="table-header text-left">{{ t('common.actions') }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="user in filteredUsers" :key="user.id" class="table-row">
                <td class="table-cell font-semibold text-[var(--color-text-primary)]">
                  <div class="flex items-center">
                    <div class="h-8 w-8 rounded-full bg-[var(--color-primary)]/20 text-[var(--color-primary)] flex items-center justify-center font-bold mr-3">
                      {{ user.name.charAt(0).toUpperCase() }}
                    </div>
                    {{ user.name }}
                  </div>
                </td>
                <td class="table-cell text-[var(--color-text-secondary)]">{{ user.email }}</td>
                <td class="table-cell">
                  <span class="badge uppercase tracking-wider text-[10px]" :class="{
                    'bg-purple-500/10 text-purple-400 border border-purple-500/20': user.role === 'admin',
                    'bg-blue-500/10 text-blue-400 border border-blue-500/20': user.role === 'agent',
                    'bg-amber-500/10 text-amber-400 border border-amber-500/20': user.role === 'accountant'
                  }">{{ t(`roles.${user.role}`) }}</span>
                </td>
                <td class="table-cell">
                  <button @click="toggleStatus(user)" class="badge cursor-pointer transition-colors" :class="user.status === 'active' ? 'bg-green-500/10 text-green-400 hover:bg-green-500/20' : 'bg-gray-500/10 text-gray-400 hover:bg-gray-500/20'">
                    {{ user.status === 'active' ? t('common.active') : t('common.inactive') }}
                  </button>
                </td>
                <td class="table-cell">
                  <div class="flex items-center gap-2">
                    <button @click="openEdit(user)" class="action-btn action-btn-edit">{{ t('common.edit') }}</button>
                    <button @click="deleteUser(user)" class="action-btn action-btn-delete">{{ t('common.delete') }}</button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Modal Form -->
    <div v-if="isModalOpen" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
      <div class="bg-[var(--color-surface)] border border-[var(--color-border)] rounded-lg w-full max-w-md overflow-hidden shadow-2xl">
        <div class="p-6 border-b border-[var(--color-border)] flex justify-between items-center bg-white/[0.02]">
          <h3 class="text-xl font-bold text-[var(--color-text-primary)]">{{ editingUser ? t('users.editUser') : t('users.addUser') }}</h3>
          <button @click="isModalOpen = false" class="text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)] transition-colors text-sm">✕</button>
        </div>
        <form @submit.prevent="submitUser" class="p-6 space-y-4">
          <p v-if="error" class="text-red-400 text-sm bg-red-400/10 border border-red-400/20 rounded px-3 py-2">{{ error }}</p>
          <div>
            <label class="form-label">{{ t('users.fullName') }}</label>
            <input v-model="form.name" type="text" required class="input-base" />
          </div>
          <div>
            <label class="form-label">{{ t('users.emailAddress') }}</label>
            <input v-model="form.email" type="email" required class="input-base" />
          </div>
          <div>
            <label class="form-label">{{ t('common.password') }} <span v-if="editingUser" class="lowercase text-gray-500 font-normal">{{ t('users.leaveBlank') }}</span></label>
            <div class="relative">
              <input v-model="form.password" :type="showPassword ? 'text' : 'password'" :required="!editingUser" class="input-base pr-10" />
              <button type="button" @click="showPassword = !showPassword" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-200 transition-colors">
                <svg v-if="!showPassword" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                <svg v-else xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L3 3m6.878 6.878L21 21" /></svg>
              </button>
            </div>
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="form-label">{{ t('common.role') }}</label>
              <select v-model="form.role" class="input-base">
                <option value="agent">{{ t('users.agent') }}</option>
                <option value="accountant">{{ t('users.accountant') }}</option>
              </select>
            </div>
            <div>
              <label class="form-label">{{ t('common.status') }}</label>
              <select v-model="form.status" class="input-base">
                <option value="active">{{ t('common.active') }}</option>
                <option value="inactive">{{ t('common.inactive') }}</option>
              </select>
            </div>
          </div>
          <div v-if="form.role === 'agent'" class="flex items-center gap-3 p-3 rounded-lg bg-white/[0.02] border border-[var(--color-border)]">
            <button type="button" @click="form.can_edit_after_lock = !form.can_edit_after_lock" 
              class="relative w-10 h-5 rounded-full transition-colors duration-200 shrink-0"
              :class="form.can_edit_after_lock ? 'bg-[var(--color-primary)]' : 'bg-gray-600'">
              <span class="absolute top-0.5 left-0.5 w-4 h-4 bg-white rounded-full shadow transition-transform duration-200"
                :class="form.can_edit_after_lock ? 'translate-x-5' : ''"></span>
            </button>
            <div>
              <p class="text-sm font-medium text-[var(--color-text-primary)]">{{ t('users.editAfter15') }}</p>
              <p class="text-[10px] text-gray-400">{{ t('users.editAfter15Hint') }}</p>
            </div>
          </div>
          <div class="flex gap-3 pt-2">
            <button type="button" @click="isModalOpen = false" class="btn-secondary flex-1">{{ t('common.cancel') }}</button>
            <button type="submit" class="btn-primary flex-1">{{ editingUser ? t('common.saveChanges') : t('users.createUser') }}</button>
          </div>
        </form>
      </div>
    </div>
  </MainLayout>
</template>

