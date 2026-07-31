import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '../services/api'
import type { AuthUser } from '../types/api'

export const useAuthStore = defineStore('auth', () => {
  const token = ref<string | null>(localStorage.getItem('vitalis_token'))
  const user = ref<AuthUser | null>(JSON.parse(localStorage.getItem('vitalis_user') ?? 'null'))

  const isAuthenticated = computed(() => Boolean(token.value))
  const isReception = computed(() => user.value?.role === 'reception')
  const isPractitioner = computed(() => user.value?.role === 'practitioner')

  async function login(email: string, password: string) {
    const response = await api.post('/auth/login', { email, password })
    token.value = response.data.token
    user.value = response.data.user
    localStorage.setItem('vitalis_token', response.data.token)
    localStorage.setItem('vitalis_user', JSON.stringify(response.data.user))
  }

  async function logout() {
    try {
      await api.post('/auth/logout')
    } finally {
      token.value = null
      user.value = null
      localStorage.removeItem('vitalis_token')
      localStorage.removeItem('vitalis_user')
    }
  }

  return { token, user, isAuthenticated, isReception, isPractitioner, login, logout }
})
