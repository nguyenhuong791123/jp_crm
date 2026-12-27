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

import { usersApi } from './users'

describe('usersApi', () => {
  beforeEach(() => {
    mockGet.mockReset()
    mockPost.mockReset()
    mockPut.mockReset()
    mockDelete.mockReset()
  })

  it('list() が /users に GET リクエストを送ること', async () => {
    mockGet.mockResolvedValueOnce({ data: { data: [], meta: {} } })
    await usersApi.list({ page: 1, per_page: 20 })
    expect(mockGet).toHaveBeenCalledWith('/users', { params: { page: 1, per_page: 20 } })
  })

  it('get() が /users/:id に GET リクエストを送ること', async () => {
    mockGet.mockResolvedValueOnce({ data: { data: {} } })
    await usersApi.get(1)
    expect(mockGet).toHaveBeenCalledWith('/users/1')
  })

  it('invite() が /users/invite に POST リクエストを送ること', async () => {
    const payload = { email: 'test@example.com', role_id: 'staff' }
    mockPost.mockResolvedValueOnce({ data: { data: {} } })
    await usersApi.invite(payload)
    expect(mockPost).toHaveBeenCalledWith('/users/invite', payload)
  })

  it('update() が /users/:id に PUT リクエストを送ること', async () => {
    mockPut.mockResolvedValueOnce({ data: { data: {} } })
    await usersApi.update(3, { job_title: '校舎長' })
    expect(mockPut).toHaveBeenCalledWith('/users/3', { job_title: '校舎長' })
  })

  it('suspend() が /users/:id/suspend に POST リクエストを送ること', async () => {
    mockPost.mockResolvedValueOnce({ data: {} })
    await usersApi.suspend(4, 1)
    expect(mockPost).toHaveBeenCalledWith('/users/4/suspend', { state_version: 1 })
  })

  it('activate() が /users/:id/activate に POST リクエストを送ること', async () => {
    mockPost.mockResolvedValueOnce({ data: {} })
    await usersApi.activate(4, 2)
    expect(mockPost).toHaveBeenCalledWith('/users/4/activate', { state_version: 2 })
  })

  it('delete() が /users/:id に DELETE リクエストを送ること', async () => {
    mockDelete.mockResolvedValueOnce({ data: {} })
    await usersApi.delete(5, 1)
    expect(mockDelete).toHaveBeenCalledWith('/users/5', { data: { state_version: 1 } })
  })

  it('resendInvite() が /users/:id/resend-invite に POST リクエストを送ること', async () => {
    mockPost.mockResolvedValueOnce({ data: {} })
    await usersApi.resendInvite(6)
    expect(mockPost).toHaveBeenCalledWith('/users/6/resend-invite')
  })
})
