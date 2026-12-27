import { api } from './client'

export interface StudentListParams {
  search?: string
  status?: string
  course?: string
  school_branch?: string
  primary_instructor_id?: string
  suspended_only?: string
  enrolled_from?: string
  enrolled_to?: string
  sort_by?: string
  sort_dir?: string
  page?: number
  per_page?: number
}

export const studentsApi = {
  list: (params: StudentListParams) => api.get('/students', { params }),
  get: (id: number) => api.get(`/students/${id}`),
  create: (data: Record<string, unknown>) => api.post('/students', data),
  update: (id: number, data: Record<string, unknown>) => api.put(`/students/${id}`, data),
  changeStatus: (id: number, action: string, state_version: number) =>
    api.post(`/students/${id}/status`, { action, state_version }),
  delete: (id: number, state_version: number) => api.delete(`/students/${id}`, { data: { state_version } }),
}