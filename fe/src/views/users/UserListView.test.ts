import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { createRouter, createMemoryHistory } from 'vue-router'

const mockList = vi.fn()
const mockResendInvite = vi.fn()
const mockSuspend = vi.fn()

vi.mock('@/api/users', () => ({
  usersApi: {
    list: mockList,
    resendInvite: mockResendInvite,
    suspend: mockSuspend,
  },
}))
vi.mock('@/stores/toast', () => ({
  useToastStore: () => ({ success: vi.fn(), error: vi.fn() }),
}))
vi.mock('@/styles/main.scss', () => ({}))

import UserListView from './UserListView.vue'

const router = createRouter({
  history: createMemoryHistory(),
  routes: [
    { path: '/users', component: UserListView },
    { path: '/users/invite', component: { template: '<div />' } },
    { path: '/users/:id', component: { template: '<div />' } },
    { path: '/users/:id/edit', component: { template: '<div />' } },
  ],
})

const mockUsers = [
  {
    id: 1, user_code: 'USR-00001',
    last_name_kanji: '山田', first_name_kanji: '太郎',
    last_name_kana: 'ヤマダ', first_name_kana: 'タロウ',
    email: 'yamada@example.com',
    role: 'system_admin', branch_id: '本部',
    status: 'active', mfa_enabled: true,
    last_login_at: '2026-12-01T09:00:00Z',
    invited_at: '2026-01-01T00:00:00Z',
    created_at: '2026-01-01T00:00:00Z',
    state_version: 1,
  },
  {
    id: 2, user_code: 'USR-00002',
    last_name_kanji: '鈴木', first_name_kanji: '花子',
    last_name_kana: 'スズキ', first_name_kana: 'ハナコ',
    email: 'suzuki@example.com',
    role: 'head_admin', branch_id: '本部',
    status: 'invited', mfa_enabled: false,
    last_login_at: null,
    invited_at: '2026-11-01T00:00:00Z',
    created_at: '2026-11-01T00:00:00Z',
    state_version: 1,
  },
]

describe('UserListView', () => {
  beforeEach(async () => {
    setActivePinia(createPinia())
    mockList.mockReset()
    mockList.mockResolvedValue({
      data: {
        data: mockUsers,
        meta: { total: 2, per_page: 20, current_page: 1, last_page: 1 },
      },
    })
    await router.push('/users')
    await router.isReady()
  })

  const mountView = () =>
    mount(UserListView, {
      global: { plugins: [router, createPinia()] },
    })

  it('ページタイトル「ユーザー・ロール管理」が表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('ユーザー・ロール管理')
  })

  it('「ユーザーを招待する」ボタンが表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('ユーザーを招待する')
  })

  it('ユーザー一覧が表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('USR-00001')
    expect(wrapper.text()).toContain('山田 太郎')
  })

  it('複数ユーザーが表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('USR-00002')
    expect(wrapper.text()).toContain('鈴木 花子')
  })

  it('ステータスフィルタが表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('すべてのステータス')
  })

  it('ロールフィルタが表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('すべてのロール')
  })

  it('データが空の場合「データがありません」が表示されること', async () => {
    mockList.mockResolvedValueOnce({
      data: { data: [], meta: { total: 0, per_page: 20, current_page: 1, last_page: 1 } },
    })
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('データがありません')
  })

  it('検索フォームが表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    const input = wrapper.find('input[placeholder*="氏名"]')
    expect(input.exists()).toBe(true)
  })
})
