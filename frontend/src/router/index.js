import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const routes = [
  { path: '/login', name: 'login', component: () => import('@/views/auth/Login.vue'), meta: { guest: true } },

  // Admin routes
  {
    path: '/',
    component: () => import('@/layouts/AdminLayout.vue'),
    meta: { requiresAuth: true, role: 'admin' },
    children: [
      { path: '', name: 'dashboard', component: () => import('@/views/admin/Dashboard.vue') },
      { path: 'tasks', name: 'tasks', component: () => import('@/views/admin/Tasks.vue') },
      { path: 'tasks/:id', name: 'task-detail', component: () => import('@/views/admin/TaskDetail.vue') },
      { path: 'clients', name: 'clients', component: () => import('@/views/admin/Clients.vue') },
      { path: 'projects', name: 'projects', component: () => import('@/views/admin/Projects.vue') },
      { path: 'invoices', name: 'invoices', component: () => import('@/views/admin/Invoices.vue') },
      { path: 'invoices/:id', name: 'invoice-detail', component: () => import('@/views/admin/InvoiceDetail.vue') },
      { path: 'analytics', name: 'analytics', component: () => import('@/views/admin/Analytics.vue') },
      { path: 'daily', name: 'daily', component: () => import('@/views/admin/DailyJournal.vue') },
      { path: 'notes', name: 'notes', component: () => import('@/views/admin/Notes.vue') },
      { path: 'settings', name: 'settings', component: () => import('@/views/admin/Settings.vue') },
    ],
  },

  // Client routes
  {
    path: '/client',
    component: () => import('@/layouts/ClientLayout.vue'),
    meta: { requiresAuth: true, role: 'client' },
    children: [
      { path: '', name: 'client-dashboard', component: () => import('@/views/client/Dashboard.vue') },
      { path: 'tasks', name: 'client-tasks', component: () => import('@/views/client/Tasks.vue') },
      { path: 'tasks/:id', name: 'client-task', component: () => import('@/views/client/TaskDetail.vue') },
      { path: 'invoices', name: 'client-invoices', component: () => import('@/views/client/Invoices.vue') },
    ],
  },

  { path: '/:pathMatch(.*)*', redirect: '/' },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior: () => ({ top: 0 }),
})

// Navigation guard
router.beforeEach((to, from, next) => {
  const auth = useAuthStore()

  if (to.meta.guest && auth.isAuthenticated) {
    return next(auth.isAdmin ? '/' : '/client')
  }
  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return next('/login')
  }
  if (to.meta.role && auth.user?.role !== to.meta.role) {
    return next(auth.isAdmin ? '/' : '/client')
  }
  next()
})

export default router
