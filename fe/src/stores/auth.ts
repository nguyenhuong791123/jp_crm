import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { api } from '@/api/client'

export interface AuthUser {
  id: number
  user_code: string
  full_name: string
  full_name_kana: string
  email: string
  role: string
  branch_id: string
  job_title: string | null
  status: string
  mfa_enabled: boolean
  avatar_url: string | null
  last_login_at: string | null
}

export const useAuthStore = defineStore('auth', () => {
  const user = ref<AuthUser | null>(null)
  const token = ref<string | null>(localStorage.getItem('auth_token'))

  const isLoggedIn = computed(() => !!token.value && !!user.value)
  const isAdmin = computed(() => user.value?.role === 'system_admin')
  const isHeadAdmin = computed(() => ['system_admin', 'head_admin'].includes(user.value?.role ?? ''))
  const isBranchAdmin = computed(() => ['system_admin', 'head_admin', 'branch_admin'].includes(user.value?.role ?? ''))

  async function demoLogin(role: string) {
    const res = await api.post('/auth/demo', { role })
    token.value = res.data.data.token
    user.value = res.data.data.user
    localStorage.setItem('auth_token', token.value!)
  }

  async function googleLogin(idToken: string) {
    api.defaults.headers.common['Authorization'] = `Bearer ${idToken}`
    const res = await api.post('/auth/google', { id_token: idToken })
    token.value = idToken
    user.value = res.data.data
    localStorage.setItem('auth_token', idToken)
  }

  async function fetchMe() {
    if (!token.value) return
    try {
      api.defaults.headers.common['Authorization'] = `Bearer ${token.value}`
      const res = await api.get('/auth/me')
      user.value = res.data.data
    } catch {
      logout()
    }
  }

  function logout() {
    api.post('/auth/logout').catch(() => {})
    token.value = null
    user.value = null
    localStorage.removeItem('auth_token')
    delete api.defaults.headers.common['Authorization']
    window.location.href = '/login'
  }

  if (token.value) {
    api.defaults.headers.common['Authorization'] = `Bearer ${token.value}`
    fetchMe()
  }

  return { user, token, isLoggedIn, isAdmin, isHeadAdmin, isBranchAdmin, demoLogin, googleLogin, logout, fetchMe }
})