import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { authApi } from '@/api'

export const useAuthStore = defineStore('auth', () => {
  const user  = ref(JSON.parse(localStorage.getItem('auth_user') || 'null'))
  const token = ref(localStorage.getItem('auth_token') || null)

  const isAuthenticated = computed(() => !!token.value)
  const isAdmin  = computed(() => user.value?.role === 'admin')
  const isClient = computed(() => user.value?.role === 'client')

  async function login(credentials) {
    const { data } = await authApi.login(credentials)
    token.value = data.token
    user.value  = data.user
    localStorage.setItem('auth_token', data.token)
    localStorage.setItem('auth_user', JSON.stringify(data.user))
    return data
  }

  async function logout() {
    try { await authApi.logout() } catch {}
    token.value = null
    user.value  = null
    localStorage.removeItem('auth_token')
    localStorage.removeItem('auth_user')
  }

  async function fetchMe() {
    const { data } = await authApi.me()
    user.value = data.user
    localStorage.setItem('auth_user', JSON.stringify(data.user))
  }

  function updateUser(updates) {
    user.value = { ...user.value, ...updates }
    localStorage.setItem('auth_user', JSON.stringify(user.value))
  }

  return { user, token, isAuthenticated, isAdmin, isClient, login, logout, fetchMe, updateUser }
})
