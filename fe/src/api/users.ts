import { api } from './client'

export interface UserListParams {
  search?: string
  status?: string
  role?: string
  branch_id?: string
  mfa_enabled?: string
  invited_from?: string
  invited_to?: string
  sort_by?: string
  sort_dir?: string
  page?: number
  per_page?: number
}

export const usersApi = {
  list: (params: UserListParams) => api.get('/users', { params }),
  get: (id: number) => api.get(`/users/${id}`),
  invite: (data: Record<string, unknown>) => api.post('/users/invite', data),
  update: (id: number, data: Record<string, unknown>) => api.put(`/users/${id}`, data),
  suspend: (id: number, state_version: number) => api.post(`/users/${id}/suspend`, { state_version }),
  activate: (id: number, state_version: number) => api.post(`/users/${id}/activate`, { state_version }),
  delete: (id: number, state_version: number) => api.delete(`/users/${id}`, { data: { state_version } }),
  resendInvite: (id: number) => api.post(`/users/${id}/resend-invite`),
}