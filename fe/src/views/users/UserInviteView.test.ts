import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { createRouter, createMemoryHistory } from 'vue-router'

const mockInvite = vi.fn()
vi.mock('@/api/users', () => ({
  usersApi: { invite: mockInvite },
}))
vi.mock('@/stores/toast', () => ({
  useToastStore: () => ({ success: vi.fn(), error: vi.fn() }),
}))
vi.mock('@/styles/main.scss', () => ({}))

import UserInviteView from './UserInviteView.vue'

const router = createRouter({
  history: createMemoryHistory(),
  routes: [
    { path: '/users', component: { template: '<div />' } },
    { path: '/users/invite', component: UserInviteView },
  ],
})

describe('UserInviteView', () => {
  beforeEach(async () => {
    setActivePinia(createPinia())
    mockInvite.mockReset()
    await router.push('/users/invite')
    await router.isReady()
  })

  const mountView = () =>
    mount(UserInviteView, {
      global: { plugins: [router, createPinia()] },
    })

  it('「ユーザーを招待する」タイトルが表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('ユーザーを招待する')
  })

  it('メールアドレス入力フィールドが表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    const emailInput = wrapper.find('input[type="email"]')
    expect(emailInput.exists()).toBe(true)
  })

  it('ロール選択肢が表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('教室スタッフ')
    expect(wrapper.text()).toContain('校舎管理者')
    expect(wrapper.text()).toContain('本部管理者')
    expect(wrapper.text()).toContain('システム管理者')
  })

  it('「招待を送信する」ボタンが表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    const btn = wrapper.findAll('button').find(b => b.text().includes('招待を送信する'))
    expect(btn).toBeDefined()
  })

  it('バリデーションエラー時にエラーメッセージが表示されること', async () => {
    mockInvite.mockRejectedValueOnce({
      response: {
        status: 422,
        data: {
          error: {
            details: {
              email: ['メールアドレスは必須です'],
            },
          },
        },
      },
    })
    const wrapper = mountView()
    await flushPromises()
    await wrapper.find('form').trigger('submit')
    await flushPromises()
    expect(wrapper.text()).toContain('メールアドレスは必須です')
  })

  it('成功時に usersApi.invite が呼ばれること', async () => {
    mockInvite.mockResolvedValueOnce({ data: { data: {} } })
    const wrapper = mountView()
    await flushPromises()

    // 必須フィールドを入力
    const inputs = wrapper.findAll('input')
    // 氏名（姓）
    const lastNameInput = inputs.find(i => i.attributes('placeholder')?.includes('荒木'))
    if (lastNameInput) await lastNameInput.setValue('テスト')
    // 氏名（名）
    const firstNameInput = inputs.find(i => i.attributes('placeholder')?.includes('誠'))
    if (firstNameInput) await firstNameInput.setValue('ユーザー')

    await wrapper.find('form').trigger('submit')
    await flushPromises()
    expect(mockInvite).toHaveBeenCalled()
  })

  it('重複送信防止キーフィールドが表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('重複送信防止キー')
  })
})
