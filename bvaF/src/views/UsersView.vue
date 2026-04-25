<script setup>
import MainLayout from '@/components/layout/MainLayout.vue'
import { ref, onMounted, computed } from 'vue'
import api from '@/services/api'

const users = ref([])
const isModalOpen = ref(false)
const editingUser = ref(null)
const error = ref('')
const searchQuery = ref('')

const form = ref({ name: '', email: '', password: '', role: 'agent', status: 'active' })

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
  form.value = { name: '', email: '', password: '', role: 'agent', status: 'active' }
  error.value = ''
  isModalOpen.value = true
}

const openEdit = (user) => {
  editingUser.value = user
  form.value = { name: user.name, email: user.email, password: '', role: user.role, status: user.status }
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
    error.value = err?.response?.data?.message || 'Failed to save user.'
  }
}

const deleteUser = async (user) => {
  if (!confirm(`Delete ${user.name}?`)) return
  try {
    await api.delete(`/users/${user.id}`)
    await loadUsers()
  } catch (err) {
    alert('Failed to delete user.')
  }
}

const toggleStatus = async (user) => {
  const newStatus = user.status === 'active' ? 'inactive' : 'active'
  try {
    await api.put(`/users/${user.id}`, { status: newStatus })
    user.status = newStatus
  } catch (err) {
    alert('Failed to update status.')
  }
}
</script>

<template>
  <MainLayout>
    <div class="space-y-6">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <h2 class="text-2xl font-bold text-[var(--color-text-primary)]">Users</h2>
          <p class="text-[var(--color-text-secondary)] text-sm mt-1">Manage system access and roles.</p>
        </div>
        <div class="flex items-center gap-3">
          <div class="relative w-64">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
              <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
              </svg>
            </div>
            <input type="text" v-model="searchQuery" class="input-base pl-10 h-9 text-sm" placeholder="Search users..." />
          </div>
          <button @click="openCreate" class="btn-primary flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" /></svg>
            Add User
          </button>
        </div>
      </div>

      <div class="card-base p-0 overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left">
            <thead>
              <tr>
                <th class="table-header">Name</th>
                <th class="table-header">Email</th>
                <th class="table-header">Role</th>
                <th class="table-header">Status</th>
                <th class="table-header text-center">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-white/5">
              <tr v-for="user in filteredUsers" :key="user.id" class="table-row group">
                <td class="table-cell">
                  <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-gradient-to-br from-[var(--color-primary)] to-blue-500 flex items-center justify-center text-white font-bold mr-3 text-sm shadow-sm">
                      {{ user.name?.charAt(0) || 'A' }}
                    </div>
                    <span class="font-medium text-[var(--color-text-primary)]">{{ user.name }}</span>
                  </div>
                </td>
                <td class="table-cell text-[var(--color-text-secondary)]">{{ user.email }}</td>
                <td class="table-cell">
                  <span class="badge uppercase tracking-wider text-[10px]" :class="{
                    'bg-purple-500/10 text-purple-400 border border-purple-500/20': user.role === 'admin',
                    'bg-blue-500/10 text-blue-400 border border-blue-500/20': user.role === 'accountant',
                    'bg-teal-500/10 text-teal-400 border border-teal-500/20': user.role === 'agent'
                  }">{{ user.role }}</span>
                </td>
                <td class="table-cell">
                  <button @click="toggleStatus(user)" class="badge cursor-pointer transition-colors" :class="user.status === 'active' ? 'bg-green-500/10 text-green-400 hover:bg-green-500/20' : 'bg-gray-500/10 text-gray-400 hover:bg-gray-500/20'">
                    {{ user.status }}
                  </button>
                </td>
                <td class="table-cell text-center">
                  <div class="flex justify-center gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                    <button @click="openEdit(user)" class="p-1 text-gray-400 hover:text-white hover:bg-white/10 rounded transition-colors">
                      <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                    </button>
                    <button v-if="user.role !== 'admin'" @click="deleteUser(user)" class="p-1 text-gray-400 hover:text-red-400 hover:bg-red-400/10 rounded transition-colors">
                      <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Modal -->
    <div v-if="isModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
      <div class="bg-[var(--color-surface)] border border-white/10 rounded-xl w-full max-w-md shadow-2xl">
        <div class="p-6 border-b border-white/5 flex justify-between items-center">
          <h3 class="text-lg font-bold text-[var(--color-text-primary)]">{{ editingUser ? 'Edit User' : 'Add User' }}</h3>
          <button @click="isModalOpen = false" class="text-gray-400 hover:text-white">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
          </button>
        </div>
        <form @submit.prevent="submitUser" class="p-6 space-y-4">
          <p v-if="error" class="text-red-400 text-sm bg-red-400/10 border border-red-400/20 rounded px-3 py-2">{{ error }}</p>
          <div>
            <label class="block text-xs text-[var(--color-text-secondary)] uppercase tracking-wider mb-1">Full Name</label>
            <input v-model="form.name" type="text" required class="input-base" placeholder="e.g. Ahmed Merzoug" />
          </div>
          <div>
            <label class="block text-xs text-[var(--color-text-secondary)] uppercase tracking-wider mb-1">Email</label>
            <input v-model="form.email" type="email" required class="input-base" placeholder="user@bva.local" />
          </div>
          <div>
            <label class="block text-xs text-[var(--color-text-secondary)] uppercase tracking-wider mb-1">Password {{ editingUser ? '(leave blank to keep)' : '' }}</label>
            <input v-model="form.password" type="password" :required="!editingUser" class="input-base" placeholder="••••••••" />
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-xs text-[var(--color-text-secondary)] uppercase tracking-wider mb-1">Role</label>
              <select v-model="form.role" class="input-base">
                <option value="agent">Agent</option>
                <option value="accountant">Accountant</option>
              </select>
            </div>
            <div>
              <label class="block text-xs text-[var(--color-text-secondary)] uppercase tracking-wider mb-1">Status</label>
              <select v-model="form.status" class="input-base">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
              </select>
            </div>
          </div>
          <div class="flex gap-3 pt-2">
            <button type="button" @click="isModalOpen = false" class="btn-secondary flex-1">Cancel</button>
            <button type="submit" class="btn-primary flex-1">{{ editingUser ? 'Save Changes' : 'Create User' }}</button>
          </div>
        </form>
      </div>
    </div>
  </MainLayout>
</template>

