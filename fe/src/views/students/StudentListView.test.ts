import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { createRouter, createMemoryHistory } from 'vue-router'

const mockList = vi.fn()
vi.mock('@/api/students', () => ({
  studentsApi: { list: mockList },
}))
vi.mock('@/stores/toast', () => ({
  useToastStore: () => ({ error: vi.fn(), success: vi.fn() }),
}))

import StudentListView from './StudentListView.vue'

const router = createRouter({
  history: createMemoryHistory(),
  routes: [
    { path: '/students', component: StudentListView },
    { path: '/students/:id', component: { template: '<div></div>' } },
    { path: '/students/new', component: { template: '<div></div>' } },
  ],
})

describe('StudentListView', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    mockList.mockReset()
  })

  it('ページタイトルが表示されること', async () => {
    mockList.mockResolvedValueOnce({
      data: { data: [], meta: { total: 0, per_page: 20, current_page: 1, last_page: 1 } },
    })
    const wrapper = mount(StudentListView, {
      global: { plugins: [createPinia(), router], stubs: { CellRenderer: true } },
    })
    await flushPromises()
    expect(wrapper.text()).toContain('在籍生徒管理')
  })

  it('新規生徒登録ボタンが表示されること', async () => {
    mockList.mockResolvedValueOnce({
      data: { data: [], meta: { total: 0, per_page: 20, current_page: 1, last_page: 1 } },
    })
    const wrapper = mount(StudentListView, {
      global: { plugins: [createPinia(), router], stubs: { CellRenderer: true } },
    })
    await flushPromises()
    expect(wrapper.text()).toContain('新規生徒登録')
  })

  it('生徒一覧が表示されること', async () => {
    mockList.mockResolvedValueOnce({
      data: {
        data: [
          { id: 1, student_code: 'STU-00001', last_name: '田中', first_name: '凛', last_name_kana: 'タナカ', first_name_kana: 'リン', course: '英語塾 J PREP', school_branch: '渋谷校', status: 'active', attendance_rate: 90, enrollment_start_date: '2024-04-01' },
        ],
        meta: { total: 1, per_page: 20, current_page: 1, last_page: 1 },
      },
    })
    const wrapper = mount(StudentListView, {
      global: { plugins: [createPinia(), router], stubs: { CellRenderer: true } },
    })
    await flushPromises()
    expect(wrapper.text()).toContain('田中')
    expect(wrapper.text()).toContain('STU-00001')
  })

  it('データなしの場合は空状態が表示されること', async () => {
    mockList.mockResolvedValueOnce({
      data: { data: [], meta: { total: 0, per_page: 20, current_page: 1, last_page: 1 } },
    })
    const wrapper = mount(StudentListView, {
      global: { plugins: [createPinia(), router], stubs: { CellRenderer: true } },
    })
    await flushPromises()
    expect(wrapper.text()).toContain('生徒が見つかりません')
  })
})
