import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { createRouter, createMemoryHistory } from 'vue-router'
import LoginView from './LoginView.vue'

// auth ストアをモック
const mockDemoLogin = vi.fn()
vi.mock('@/stores/auth', () => ({
  useAuthStore: vi.fn(() => ({
    demoLogin: mockDemoLogin,
    isLoggedIn: false,
  })),
}))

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
  })

  const mountLogin = () =>
    mount(LoginView, {
      global: { plugins: [router, createPinia()] },
    })

  it('ページタイトルが表示されること', () => {
    const wrapper = mountLogin()
    expect(wrapper.text()).toContain('J PREP 新CRMシステム')
  })

  it('デモアカウントでログインの見出しが表示されること', () => {
    const wrapper = mountLogin()
    expect(wrapper.text()).toContain('デモアカウントでログイン')
  })

  it('4つのロールボタンが表示されること', () => {
    const wrapper = mountLogin()
    const buttons = wrapper.findAll('button')
    expect(buttons.length).toBeGreaterThanOrEqual(4)
  })

  it('システム管理者ボタンが表示されること', () => {
    const wrapper = mountLogin()
    expect(wrapper.text()).toContain('システム管理者')
  })

  it('本部管理者ボタンが表示されること', () => {
    const wrapper = mountLogin()
    expect(wrapper.text()).toContain('本部管理者')
  })

  it('校舎管理者ボタンが表示されること', () => {
    const wrapper = mountLogin()
    expect(wrapper.text()).toContain('校舎管理者')
  })

  it('教室スタッフボタンが表示されること', () => {
    const wrapper = mountLogin()
    expect(wrapper.text()).toContain('教室スタッフ')
  })

  it('システム管理者ボタンクリックで demoLogin が system_admin ロールで呼ばれること', async () => {
    mockDemoLogin.mockResolvedValueOnce(undefined)
    const wrapper = mountLogin()
    const btn = wrapper.findAll('button').find(b => b.text().includes('システム管理者'))
    expect(btn).toBeDefined()
    await btn!.trigger('click')
    await flushPromises()
    expect(mockDemoLogin).toHaveBeenCalledWith('system_admin')
  })

  it('ログイン失敗時にエラーメッセージが表示されること', async () => {
    mockDemoLogin.mockRejectedValueOnce(new Error('ログイン失敗'))
    const wrapper = mountLogin()
    const btn = wrapper.findAll('button').find(b => b.text().includes('教室スタッフ'))
    await btn!.trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('ログインに失敗しました')
  })

  it('ローディング中はボタンが disabled になること', async () => {
    // demoLogin が resolve しないプロミスを返す
    mockDemoLogin.mockReturnValueOnce(new Promise(() => {}))
    const wrapper = mountLogin()
    const btn = wrapper.findAll('button').find(b => b.text().includes('システム管理者'))
    await btn!.trigger('click')
    await flushPromises()
    // disabled 属性の確認
    const allButtons = wrapper.findAll('button')
    const disabledBtns = allButtons.filter(b => b.attributes('disabled') !== undefined)
    expect(disabledBtns.length).toBeGreaterThan(0)
  })
})
