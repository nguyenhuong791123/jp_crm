import { describe, it, expect, vi, beforeEach } from 'vitest'

// axios そのものをモック
vi.mock('axios', () => {
  const mockInstance = {
    get: vi.fn(),
    post: vi.fn(),
    put: vi.fn(),
    delete: vi.fn(),
    interceptors: {
      request: { use: vi.fn() },
      response: { use: vi.fn() },
    },
    defaults: { headers: { common: {} } },
  }
  return {
    default: {
      create: vi.fn(() => mockInstance),
    },
  }
})

vi.mock('@/stores/toast', () => ({
  useToastStore: vi.fn(() => ({
    error: vi.fn(),
    warning: vi.fn(),
  })),
}))

describe('API クライアント設定', () => {
  it('axios.create が baseURL /api で呼ばれること', async () => {
    const axios = (await import('axios')).default
    // モジュールをインポートすることで create が呼ばれる
    await import('./client')
    expect(axios.create).toHaveBeenCalledWith(
      expect.objectContaining({ baseURL: '/api' })
    )
  })
})
