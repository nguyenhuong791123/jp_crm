import { api } from './client'

export const workflowsApi = {
  list: () => api.get('/workflows'),
  get: (id: number) => api.get(`/workflows/${id}`),
  create: (data: Record<string, unknown>) => api.post('/workflows', data),
  update: (id: number, data: Record<string, unknown>) => api.put(`/workflows/${id}`, data),
  delete: (id: number) => api.delete(`/workflows/${id}`),
}

export const businessFlowsApi = {
  list: () => api.get('/business-flows'),
  get: (id: number) => api.get(`/business-flows/${id}`),
  create: (data: Record<string, unknown>) => api.post('/business-flows', data),
  update: (id: number, data: Record<string, unknown>) => api.put(`/business-flows/${id}`, data),
  delete: (id: number) => api.delete(`/business-flows/${id}`),
}

export const optionsApi = {
  list: () => api.get('/options'),
  get: (groupId: number) => api.get(`/options/${groupId}`),
  addItem: (groupId: number, data: Record<string, unknown>) => api.post(`/options/${groupId}/items`, data),
  updateItem: (itemId: number, data: Record<string, unknown>) => api.put(`/options/items/${itemId}`, data),
  deleteItem: (itemId: number) => api.delete(`/options/items/${itemId}`),
}

export const serverSettingsApi = {
  list: (kind?: string) => api.get('/server-settings', { params: kind ? { kind } : {} }),
  get: (id: number) => api.get(`/server-settings/${id}`),
  create: (data: Record<string, unknown>) => api.post('/server-settings', data),
  update: (id: number, data: Record<string, unknown>) => api.put(`/server-settings/${id}`, data),
  delete: (id: number) => api.delete(`/server-settings/${id}`),
  test: (id: number) => api.post(`/server-settings/${id}/test`),
}

export const mailApi = {
  status: () => api.get('/mail/status'),
  send: (data: Record<string, unknown>) => api.post('/mail/send', data),
}