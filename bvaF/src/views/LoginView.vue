<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const authStore = useAuthStore()

const form = ref({
  email: '',
  password: '',
})

const error = ref('')
const loading = ref(false)

const handleLogin = async () => {
  error.value = ''
  loading.value = true
  try {
    await authStore.login(form.value)
    router.push('/dashboard')
  } catch (err) {
    error.value = err.response?.data?.message || 'Login failed. Please check your credentials.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="min-h-screen bg-[var(--color-background)] flex flex-col justify-center py-12 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
      <div class="flex justify-center mb-6">
        <div class="w-12 h-12 bg-[var(--color-primary)] rounded flex items-center justify-center">
          <span class="text-white font-bold text-lg tracking-tighter">BVA</span>
        </div>
      </div>
      <h2 class="mt-2 text-center text-2xl font-bold text-[var(--color-text-primary)] tracking-tight">
        Bureau Visa Alger
      </h2>
      <p class="mt-1 text-center text-sm text-[var(--color-text-secondary)]">
        Sign in to your account
      </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
      <div class="bg-[var(--color-surface)] py-8 px-6 shadow sm:rounded-lg border border-[var(--color-border)]">
        <form class="space-y-5" @submit.prevent="handleLogin">
          <div>
            <label for="email" class="form-label">Email address</label>
            <input 
              id="email" 
              name="email" 
              type="email" 
              autocomplete="email" 
              required 
              v-model="form.email"
              class="input-base"
            >
          </div>

          <div>
            <label for="password" class="form-label">Password</label>
            <input 
              id="password" 
              name="password" 
              type="password" 
              autocomplete="current-password" 
              required 
              v-model="form.password"
              class="input-base"
            >
          </div>

          <div v-if="error" class="text-red-400 text-sm bg-red-400/10 p-3 rounded border border-red-400/20">
            {{ error }}
          </div>

          <div>
            <button
              type="submit"
              :disabled="loading"
              class="btn-primary w-full py-2.5"
            >{{ loading ? 'Signing in...' : 'Sign in' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
