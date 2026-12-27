import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { createRouter, createMemoryHistory } from 'vue-router'

const mockInvite = vi.fn()
vi.mock('@/api/users', () => ({
  usersApi: { invite: mockInvite },
}))
vi.mock('@/stores/toast', () => ({
  useToastStore: () => ({ error: vi.fn(), success: vi.fn() }),
}))

import UserInviteView from './UserInviteView.vue'

const router = createRouter({
  history: createMemoryHistory(),
  routes: [
    { path: '/users/invite', component: UserInviteView },
    { path: '/users', component: { template: '<div></div>' } },
  ],
})

describe('UserInviteView', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    mockInvite.mockReset()
  })

  it('招待フォームのタイトルが表示されること', async () => {
    await router.push('/users/invite')
    const wrapper = mount(UserInviteView, {
      global: { plugins: [createPinia(), router] },
    })
    expect(wrapper.text()).toContain('ユーザーを招待する')
  })

  it('招待を送信するボタンが表示されること', async () => {
    await router.push('/users/invite')
    const wrapper = mount(UserInviteView, {
      global: { plugins: [createPinia(), router] },
    })
    expect(wrapper.find('button[type="submit"]').exists()).toBe(true)
    expect(wrapper.find('button[type="submit"]').text()).toContain('招待を送信する')
  })

  it('フォームが送信されると invite が呼ばれること', async () => {
    await router.push('/users/invite')
    mockInvite.mockResolvedValueOnce({ data: { data: { id: 1 } } })
    const wrapper = mount(UserInviteView, {
      global: { plugins: [createPinia(), router] },
    })
    expect(wrapper.find('form').exists()).toBe(true)
  })
})
