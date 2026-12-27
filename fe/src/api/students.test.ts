import { describe, it, expect, vi, beforeEach } from 'vitest'

const mockGet = vi.fn()
const mockPost = vi.fn()
const mockPut = vi.fn()
const mockDelete = vi.fn()

vi.mock('@/api/client', () => ({
  api: {
    get: mockGet,
    post: mockPost,
    put: mockPut,
    delete: mockDelete,
    defaults: { headers: { common: {} } },
    interceptors: { request: { use: vi.fn() }, response: { use: vi.fn() } },
  },
}))

import { studentsApi } from './students'

describe('studentsApi', () => {
  beforeEach(() => {
    mockGet.mockReset()
    mockPost.mockReset()
    mockPut.mockReset()
    mockDelete.mockReset()
  })

  it('list() が /students に GET リクエストを送ること', async () => {
    mockGet.mockResolvedValueOnce({ data: { data: [], meta: {} } })
    await studentsApi.list({ page: 1, per_page: 20 })
    expect(mockGet).toHaveBeenCalledWith('/students', { params: { page: 1, per_page: 20 } })
  })

  it('list() が検索パラメータを渡すこと', async () => {
    mockGet.mockResolvedValueOnce({ data: { data: [], meta: {} } })
    await studentsApi.list({ search: '田中', status: 'active', page: 1 })
    expect(mockGet).toHaveBeenCalledWith('/students', {
      params: { search: '田中', status: 'active', page: 1 },
    })
  })

  it('get() が /students/:id に GET リクエストを送ること', async () => {
    mockGet.mockResolvedValueOnce({ data: { data: {} } })
    await studentsApi.get(42)
    expect(mockGet).toHaveBeenCalledWith('/students/42')
  })

  it('create() が /students に POST リクエストを送ること', async () => {
    const payload = { last_name: '田中', first_name: '凛' }
    mockPost.mockResolvedValueOnce({ data: { data: { id: 1 } } })
    await studentsApi.create(payload)
    expect(mockPost).toHaveBeenCalledWith('/students', payload)
  })

  it('update() が /students/:id に PUT リクエストを送ること', async () => {
    const payload = { last_name: '田中' }
    mockPut.mockResolvedValueOnce({ data: { data: {} } })
    await studentsApi.update(5, payload)
    expect(mockPut).toHaveBeenCalledWith('/students/5', payload)
  })

  it('changeStatus() が /students/:id/status に POST リクエストを送ること', async () => {
    mockPost.mockResolvedValueOnce({ data: {} })
    await studentsApi.changeStatus(3, '退会処理を行う', 1)
    expect(mockPost).toHaveBeenCalledWith('/students/3/status', {
      action: '退会処理を行う',
      state_version: 1,
    })
  })

  it('delete() が /students/:id に DELETE リクエストを送ること', async () => {
    mockDelete.mockResolvedValueOnce({ data: {} })
    await studentsApi.delete(7, 2)
    expect(mockDelete).toHaveBeenCalledWith('/students/7', { data: { state_version: 2 } })
  })
})
