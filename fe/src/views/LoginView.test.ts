import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { createRouter, createMemoryHistory } from 'vue-router'

const mockDemoLogin = vi.fn()
vi.mock('@/stores/auth', () => ({
  useAuthStore: () => ({
    demoLogin: mockDemoLogin,
    isLoggedIn: false,
    user: null,
  }),
}))

import LoginView from './LoginView.vue'

const router = createRouter({
  history: createMemoryHistory(),
  routes: [
    { path: '/login', component: LoginView },
    { path: '/dashboard', component: { template: '<div>ダッシュボード</div>' } },
  ],
})

describe('LoginView', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    mockDemoLogin.mockReset()
    vi.clearAllMocks()
  })

  it('ページタイトルが表示されること', () => {
    const wrapper = mount(LoginView, {
      global: { plugins: [createPinia(), router] },
    })
    expect(wrapper.text()).toContain('J PREP 新CRMシステム')
  })

  it('デモアカウントでログインの見出しが表示されること', () => {
    const wrapper = mount(LoginView, {
      global: { plugins: [createPinia(), router] },
    })
    expect(wrapper.text()).toContain('デモアカウントでログイン')
  })

  it('4つのロールボタンが表示されること', () => {
    const wrapper = mount(LoginView, {
      global: { plugins: [createPinia(), router] },
    })
    expect(wrapper.text()).toContain('システム管理者')
    expect(wrapper.text()).toContain('本部管理者')
    expect(wrapper.text()).toContain('校舎管理者')
    expect(wrapper.text()).toContain('教室スタッフ')
  })

  it('システム管理者ボタンクリックで demoLogin が呼ばれること', async () => {
    mockDemoLogin.mockResolvedValueOnce(undefined)
    const wrapper = mount(LoginView, {
      global: { plugins: [createPinia(), router] },
    })
    const btn = wrapper.findAll('button').find(b => b.text().includes('システム管理者'))
    await btn?.trigger('click')
    await flushPromises()
    expect(mockDemoLogin).toHaveBeenCalledWith('system_admin')
  })

  it('ログイン失敗時にエラーメッセージが表示されること', async () => {
    mockDemoLogin.mockRejectedValueOnce({
      response: { data: { error: { message: 'デモユーザーが見つかりません' } } },
    })
    const wrapper = mount(LoginView, {
      global: { plugins: [createPinia(), router] },
    })
    const btn = wrapper.findAll('button').find(b => b.text().includes('システム管理者'))
    await btn?.trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('デモユーザーが見つかりません')
  })
})
