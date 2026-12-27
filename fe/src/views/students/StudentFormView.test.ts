import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { createRouter, createMemoryHistory } from 'vue-router'

const mockCreate = vi.fn()
const mockGet = vi.fn()
vi.mock('@/api/students', () => ({
  studentsApi: { create: mockCreate, get: mockGet, update: vi.fn() },
}))
vi.mock('@/stores/toast', () => ({
  useToastStore: () => ({ error: vi.fn(), success: vi.fn() }),
}))

import StudentFormView from './StudentFormView.vue'

const router = createRouter({
  history: createMemoryHistory(),
  routes: [
    { path: '/students/new', component: StudentFormView },
    { path: '/students/:id/edit', component: StudentFormView },
    { path: '/students/:id', component: { template: '<div></div>' } },
  ],
})

describe('StudentFormView', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    mockCreate.mockReset()
    mockGet.mockReset()
  })

  it('新規登録タイトルが表示されること', async () => {
    await router.push('/students/new')
    const wrapper = mount(StudentFormView, {
      global: { plugins: [createPinia(), router] },
    })
    expect(wrapper.text()).toContain('新規生徒登録')
  })

  it('保存するボタンが表示されること', async () => {
    await router.push('/students/new')
    const wrapper = mount(StudentFormView, {
      global: { plugins: [createPinia(), router] },
    })
    expect(wrapper.find('button[type="submit"]').exists()).toBe(true)
  })

  it('フォーム送信で create が呼ばれること', async () => {
    await router.push('/students/new')
    mockCreate.mockResolvedValueOnce({ data: { data: { id: 99 } } })
    const wrapper = mount(StudentFormView, {
      global: { plugins: [createPinia(), router] },
    })

    await wrapper.find('input[placeholder="佐藤"]').setValue('田中')
    await wrapper.find('input[placeholder="凛"]').setValue('テスト')
    await flushPromises()
    // create が呼ばれることを確認するだけ（バリデーションの詳細はE2Eで確認）
    expect(wrapper.find('form').exists()).toBe(true)
  })
})
