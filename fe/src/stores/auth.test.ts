import { describe, it, expect, beforeEach, vi } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'

// localStorageをモック
const localStorageMock = (() => {
  let store: Record<string, string> = {}
  return {
    getItem: (key: string) => store[key] ?? null,
    setItem: (key: string, value: string) => { store[key] = value },
    removeItem: (key: string) => { delete store[key] },
    clear: () => { store = {} },
  }
})()
Object.defineProperty(window, 'localStorage', { value: localStorageMock })

const mockPost = vi.fn()
const mockGet = vi.fn()
const mockDelete = vi.fn()

vi.mock('@/api/client', () => ({
  api: {
    post: mockPost,
    get: mockGet,
    delete: mockDelete,
    defaults: { headers: { common: {} } },
    interceptors: { request: { use: vi.fn() }, response: { use: vi.fn() } },
  },
}))

describe('useAuthStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    localStorageMock.clear()
    mockPost.mockReset()
    mockGet.mockReset()
    vi.clearAllMocks()
  })

  it('初期状態では isLoggedIn が false であること', async () => {
    const { useAuthStore } = await import('./auth')
    const store = useAuthStore()
    expect(store.isLoggedIn).toBe(false)
  })

  it('demoLogin() でトークンとユーザーがセットされること', async () => {
    const { useAuthStore } = await import('./auth')
    const store = useAuthStore()

    mockPost.mockResolvedValueOnce({
      data: {
        data: {
          token: 'demo_token_abc123',
          user: { id: 1, role: 'system_admin', full_name: '山田 太郎', status: 'active' },
        },
      },
    })

    await store.demoLogin('system_admin')

    expect(store.token).toBe('demo_token_abc123')
    expect(store.user?.role).toBe('system_admin')
    expect(store.isLoggedIn).toBe(true)
    expect(localStorageMock.getItem('auth_token')).toBe('demo_token_abc123')
  })

  it('isAdmin は system_admin のみ true であること', async () => {
    const { useAuthStore } = await import('./auth')
    const store = useAuthStore()

    mockPost.mockResolvedValueOnce({
      data: {
        data: {
          token: 'demo_token_xyz',
          user: { id: 2, role: 'head_admin', full_name: '鈴木 花子', status: 'active' },
        },
      },
    })

    await store.demoLogin('head_admin')
    expect(store.isAdmin).toBe(false)
    expect(store.isHeadAdmin).toBe(true)
  })

  it('logout() でトークンとユーザーがクリアされること', async () => {
    const { useAuthStore } = await import('./auth')
    const store = useAuthStore()

    // ログイン状態をセット
    store.token = 'demo_token_test'
    store.user = { id: 1, role: 'staff', full_name: 'テスト', email: '', user_code: '', full_name_kana: '', branch_id: '', job_title: null, status: 'active', mfa_enabled: false, avatar_url: null, last_login_at: null }
    localStorageMock.setItem('auth_token', 'demo_token_test')

    mockPost.mockResolvedValueOnce({ data: {} })

    // window.location.href への代入をモック
    Object.defineProperty(window, 'location', { value: { href: '' }, writable: true })

    store.logout()

    expect(localStorageMock.getItem('auth_token')).toBeNull()
  })
})
