import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import LoginView from '@/views/LoginView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    { path: '/', redirect: '/dashboard' },
    { path: '/login', name: 'login', component: LoginView, meta: { guest: true } },
    { path: '/dashboard', component: () => import('@/views/DashboardView.vue') },
    { path: '/orders', component: () => import('@/views/OrdersView.vue') },
    { path: '/orders/new', component: () => import('@/views/OrderFormView.vue'), meta: { roles: ['agent', 'admin'] } },
    { path: '/orders/:id', component: () => import('@/views/OrderDetailView.vue'), meta: { roles: ['agent', 'admin'] } },
    { path: '/cashflow', component: () => import('@/views/CashflowView.vue'), meta: { roles: ['admin', 'accountant'] } },
    { path: '/reports', component: () => import('@/views/ReportsView.vue'), meta: { roles: ['admin', 'accountant'] } },
    { path: '/agencies', component: () => import('@/views/AgenciesView.vue'), meta: { roles: ['admin', 'agent'] } },
    { path: '/agencies/:id', component: () => import('@/views/AgencyDetailView.vue'), meta: { roles: ['admin', 'agent'] } },
    { path: '/agencies/:agencyId/services/:serviceId', component: () => import('@/views/AgencyServiceView.vue'), meta: { roles: ['admin', 'agent'] } },
    { path: '/services', component: () => import('@/views/ServicesView.vue'), meta: { roles: ['admin'] } },
    { path: '/users', component: () => import('@/views/UsersView.vue'), meta: { roles: ['admin'] } },
    { path: '/activity', component: () => import('@/views/ActivityView.vue'), meta: { roles: ['admin'] } },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()
  if (auth.token && !auth.user) {
    await auth.me()
  }
  if (!to.meta.guest && !auth.isAuthenticated) return '/login'
  if (to.meta.guest && auth.isAuthenticated) return '/dashboard'
  if (to.meta.roles && !to.meta.roles.includes(auth.role)) return '/dashboard'
  return true
})

export default router
