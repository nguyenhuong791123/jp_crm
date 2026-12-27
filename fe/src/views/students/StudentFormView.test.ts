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
  useToastStore: () => ({ success: vi.fn(), error: vi.fn() }),
}))
vi.mock('@/styles/main.scss', () => ({}))

import StudentFormView from './StudentFormView.vue'

const router = createRouter({
  history: createMemoryHistory(),
  routes: [
    { path: '/students', component: { template: '<div />' } },
    { path: '/students/new', component: StudentFormView },
    { path: '/students/:id/edit', component: StudentFormView },
    { path: '/students/:id', component: { template: '<div />' } },
  ],
})

describe('StudentFormView（新規登録）', () => {
  beforeEach(async () => {
    setActivePinia(createPinia())
    mockCreate.mockReset()
    mockGet.mockReset()
    await router.push('/students/new')
    await router.isReady()
  })

  const mountView = () =>
    mount(StudentFormView, {
      global: { plugins: [router, createPinia()] },
    })

  it('「新規生徒登録」タイトルが表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('新規生徒登録')
  })

  it('氏名（姓）の入力フィールドが表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('氏名（姓）')
    const input = wrapper.find('input[placeholder*="佐藤"]')
    expect(input.exists()).toBe(true)
  })

  it('必須項目が未入力で送信するとバリデーションエラーになること', async () => {
    mockCreate.mockRejectedValueOnce({
      response: {
        status: 422,
        data: {
          error: {
            details: {
              last_name: ['氏名（姓）は必須です'],
              course: ['コースは必須です'],
            },
          },
        },
      },
    })
    const wrapper = mountView()
    await flushPromises()
    // フォームを送信
    await wrapper.find('form').trigger('submit')
    await flushPromises()
    expect(wrapper.text()).toContain('氏名（姓）は必須です')
  })

  it('保存するボタンが表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    const btn = wrapper.findAll('button').find(b => b.text().includes('保存する'))
    expect(btn).toBeDefined()
  })

  it('コース選択肢「英語塾 J PREP」が存在すること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('英語塾 J PREP')
  })

  it('校舎選択肢「渋谷校」が存在すること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('渋谷校')
  })

  it('月謝入力フィールドが表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    const input = wrapper.find('input[placeholder*="38500"]')
    expect(input.exists()).toBe(true)
  })

  it('保護者氏名フィールドが表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('保護者氏名')
  })
})
