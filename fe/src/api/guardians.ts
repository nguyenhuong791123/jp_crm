import { api } from './client'

export const guardiansApi = {
  list: (params: Record<string, unknown>) => api.get('/guardians', { params }),
  get: (id: number) => api.get(`/guardians/${id}`),
  create: (data: Record<string, unknown>) => api.post('/guardians', data),
  update: (id: number, data: Record<string, unknown>) => api.put(`/guardians/${id}`, data),
  changeStatus: (id: number, action: string, state_version: number, extra?: Record<string, unknown>) =>
    api.post(`/guardians/${id}/status`, { action, state_version, ...extra }),
  delete: (id: number, state_version: number) => api.delete(`/guardians/${id}`, { data: { state_version } }),
}