import axios from 'axios'
import { useToastStore } from '@/stores/toast'

export const api = axios.create({
  baseURL: '/api',
  timeout: 30000,
  headers: { 'Content-Type': 'application/json' },
})

api.interceptors.request.use(config => {
  const token = localStorage.getItem('auth_token')
  if (token) {
    config.headers['Authorization'] = `Bearer ${token}`
  }
  return config
})

api.interceptors.response.use(
  res => res,
  err => {
    const toast = useToastStore()
    const status = err.response?.status
    const msg = err.response?.data?.error?.message ?? 'エラーが発生しました'

    if (status === 401) {
      localStorage.removeItem('auth_token')
      window.location.href = '/login'
    } else if (status === 403) {
      toast.error('権限がありません')
    } else if (status === 409) {
      toast.warning('他のユーザーが先に更新しています。画面を再読み込みしてください')
    } else if (status === 422) {
      // バリデーションエラーは呼び出し元で処理
    } else if (status >= 500) {
      toast.error('サーバーエラーが発生しました')
    }

    return Promise.reject(err)
  }
)
