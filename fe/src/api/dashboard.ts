import { api } from './client'

export const dashboardApi = {
  get: (params: Record<string, string>) => api.get('/dashboard', { params }),
}