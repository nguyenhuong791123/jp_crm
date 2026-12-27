import { describe, it, expect, beforeEach, vi } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'

// axios モック
vi.mock('@/api/client', () => {
  const mockApi = {
    post: vi.fn(),
    get: vi.fn(),
    delete: vi.fn(),
    defaults: { headers: { common: {} } },
    interceptors: {
      request: { use: vi.fn() },
      response: { use: vi.fn() },
    },
  }
  return { api: mockApi }
})

// window.location モック
const mockLocation = { href: '' }
Object.defineProperty(window, 'location', {
  value: mockLocation,
  writable: true,
})

import { useAuthStore } from './auth'
import { api } from '@/api/client'

const mockApi = api as unknown as {
  post: ReturnType<typeof vi.fn>
  get: ReturnType<typeof vi.fn>
  defaults: { headers: { common: Record<string, string> } }
}

describe('useAuthStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    localStorage.clear()
    mockApi.post.mockReset()
    mockApi.get.mockReset()
    mockApi.defaults.headers.common = {}
    mockLocation.href = ''
  })

  it('初期状態では未ログインであること', () => {
    const store = useAuthStore()
    // トークンなし・ユーザーなし
    expect(store.isLoggedIn).toBe(false)
    expect(store.user).toBeNull()
  })

  it('isAdmin は system_admin ロールのみ true であること', () => {
    const store = useAuthStore()
    // @ts-expect-error テスト用に直接セット
    store.user = { role: 'system_admin' }
    expect(store.isAdmin).toBe(true)
    // @ts-expect-error
    store.user = { role: 'staff' }
    expect(store.isAdmin).toBe(false)
  })

  it('isHeadAdmin は system_admin と head_admin が true であること', () => {
    const store = useAuthStore()
    // @ts-expect-error
    store.user = { role: 'head_admin' }
    expect(store.isHeadAdmin).toBe(true)
    // @ts-expect-error
    store.user = { role: 'branch_admin' }
    expect(store.isHeadAdmin).toBe(false)
  })

  it('isBranchAdmin は system_admin・head_admin・branch_admin が true であること', () => {
    const store = useAuthStore()
    for (const role of ['system_admin', 'head_admin', 'branch_admin']) {
      // @ts-expect-error
      store.user = { role }
      expect(store.isBranchAdmin).toBe(true)
    }
    // @ts-expect-error
    store.user = { role: 'staff' }
    expect(store.isBranchAdmin).toBe(false)
  })

  it('demoLogin() が成功した場合にトークンとユーザーが設定されること', async () => {
    const store = useAuthStore()
    const mockUser = {
      id: 1, user_code: 'USR-00001', full_name: '山田 太郎',
      full_name_kana: 'ヤマダ タロウ', email: 'demo@example.com',
      role: 'system_admin', branch_id: '本部', job_title: null,
      status: 'active', mfa_enabled: false, avatar_url: null,
      last_login_at: null,
    }
    mockApi.post.mockResolvedValueOnce({
      data: { data: { token: 'demo_token_abc', user: mockUser } },
    })

    await store.demoLogin('system_admin')

    expect(store.token).toBe('demo_token_abc')
    expect(store.user).toEqual(mockUser)
    expect(localStorage.getItem('auth_token')).toBe('demo_token_abc')
  })

  it('logout() でトークンとユーザーがクリアされること', async () => {
    const store = useAuthStore()
    // @ts-expect-error
    store.token = 'some_token'
    // @ts-expect-error
    store.user = { id: 1, role: 'staff', full_name: 'テスト' }
    localStorage.setItem('auth_token', 'some_token')

    mockApi.post.mockResolvedValueOnce({})

    store.logout()

    expect(localStorage.getItem('auth_token')).toBeNull()
    expect(store.token).toBeNull()
    expect(store.user).toBeNull()
  })

  it('fetchMe() 成功時にユーザーが設定されること', async () => {
    const store = useAuthStore()
    // @ts-expect-error
    store.token = 'valid_token'
    const mockUser = {
      id: 2, user_code: 'USR-00002', full_name: '鈴木 花子',
      role: 'head_admin',
    }
    mockApi.get.mockResolvedValueOnce({
      data: { data: mockUser },
    })

    await store.fetchMe()

    expect(store.user).toEqual(mockUser)
  })

  it('fetchMe() が 401 などで失敗した場合に logout() が呼ばれること', async () => {
    const store = useAuthStore()
    // @ts-expect-error
    store.token = 'invalid_token'
    mockApi.get.mockRejectedValueOnce(new Error('401'))
    mockApi.post.mockResolvedValueOnce({})

    await store.fetchMe()

    expect(store.user).toBeNull()
    expect(store.token).toBeNull()
  })
})
