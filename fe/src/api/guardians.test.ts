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

import { guardiansApi } from './guardians'

describe('guardiansApi', () => {
  beforeEach(() => {
    mockGet.mockReset()
    mockPost.mockReset()
    mockPut.mockReset()
    mockDelete.mockReset()
  })

  it('list() が /guardians に GET リクエストを送ること', async () => {
    mockGet.mockResolvedValueOnce({ data: { data: [], meta: {} } })
    await guardiansApi.list({ page: 1 })
    expect(mockGet).toHaveBeenCalledWith('/guardians', { params: { page: 1 } })
  })

  it('get() が /guardians/:id に GET リクエストを送ること', async () => {
    mockGet.mockResolvedValueOnce({ data: { data: {} } })
    await guardiansApi.get(10)
    expect(mockGet).toHaveBeenCalledWith('/guardians/10')
  })

  it('create() が /guardians に POST リクエストを送ること', async () => {
    const payload = { last_name: '石川', first_name: '恵美' }
    mockPost.mockResolvedValueOnce({ data: { data: { id: 1 } } })
    await guardiansApi.create(payload)
    expect(mockPost).toHaveBeenCalledWith('/guardians', payload)
  })

  it('update() が /guardians/:id に PUT リクエストを送ること', async () => {
    mockPut.mockResolvedValueOnce({ data: { data: {} } })
    await guardiansApi.update(2, { last_name: '中村' })
    expect(mockPut).toHaveBeenCalledWith('/guardians/2', { last_name: '中村' })
  })

  it('changeStatus() が /guardians/:id/status に POST リクエストを送ること', async () => {
    mockPost.mockResolvedValueOnce({ data: {} })
    await guardiansApi.changeStatus(5, '個人情報取扱同意を記録する', 1)
    expect(mockPost).toHaveBeenCalledWith('/guardians/5/status', {
      action: '個人情報取扱同意を記録する',
      state_version: 1,
    })
  })

  it('changeStatus() が追加パラメータを渡せること', async () => {
    mockPost.mockResolvedValueOnce({ data: {} })
    await guardiansApi.changeStatus(6, '個人情報削除依頼を受け付ける', 2, { note: 'テスト' })
    expect(mockPost).toHaveBeenCalledWith('/guardians/6/status', {
      action: '個人情報削除依頼を受け付ける',
      state_version: 2,
      note: 'テスト',
    })
  })

  it('delete() が /guardians/:id に DELETE リクエストを送ること', async () => {
    mockDelete.mockResolvedValueOnce({ data: {} })
    await guardiansApi.delete(3, 1)
    expect(mockDelete).toHaveBeenCalledWith('/guardians/3', { data: { state_version: 1 } })
  })
})
