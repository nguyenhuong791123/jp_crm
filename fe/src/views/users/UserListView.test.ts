import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { createRouter, createMemoryHistory } from 'vue-router'

const mockList = vi.fn()
vi.mock('@/api/users', () => ({
  usersApi: { list: mockList },
}))
vi.mock('@/stores/toast', () => ({
  useToastStore: () => ({ error: vi.fn(), success: vi.fn() }),
}))

import UserListView from './UserListView.vue'

const router = createRouter({
  history: createMemoryHistory(),
  routes: [
    { path: '/users', component: UserListView },
    { path: '/users/:id', component: { template: '<div></div>' } },
    { path: '/users/invite', component: { template: '<div></div>' } },
  ],
})

describe('UserListView', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    mockList.mockReset()
  })

  it('ページタイトルが表示されること', async () => {
    mockList.mockResolvedValueOnce({
      data: { data: [], meta: { total: 0, per_page: 20, current_page: 1, last_page: 1 } },
    })
    const wrapper = mount(UserListView, {
      global: { plugins: [createPinia(), router], stubs: { CellRenderer: true } },
    })
    await flushPromises()
    expect(wrapper.text()).toContain('ユーザー・ロール管理')
  })

  it('ユーザー一覧が表示されること', async () => {
    mockList.mockResolvedValueOnce({
      data: {
        data: [
          { id: 1, user_code: 'USR-00001', last_name_kanji: '山田', first_name_kanji: '太郎', last_name_kana: 'ヤマダ', first_name_kana: 'タロウ', email: 'admin@jprep.co.jp', role: 'system_admin', branch_id: '本部', status: 'active', last_login_at: '2026-12-01' },
        ],
        meta: { total: 1, per_page: 20, current_page: 1, last_page: 1 },
      },
    })
    const wrapper = mount(UserListView, {
      global: { plugins: [createPinia(), router], stubs: { CellRenderer: true } },
    })
    await flushPromises()
    expect(wrapper.text()).toContain('山田')
  })
})
