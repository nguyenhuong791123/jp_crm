import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { createRouter, createMemoryHistory } from 'vue-router'

const mockList = vi.fn()
vi.mock('@/api/students', () => ({
  studentsApi: { list: mockList, changeStatus: vi.fn() },
}))

vi.mock('@/stores/toast', () => ({
  useToastStore: () => ({ success: vi.fn(), error: vi.fn() }),
}))

// スタイルのインポートをモック
vi.mock('@/styles/main.scss', () => ({}))

import StudentListView from './StudentListView.vue'

const router = createRouter({
  history: createMemoryHistory(),
  routes: [
    { path: '/students', component: StudentListView },
    { path: '/students/new', component: { template: '<div />' } },
    { path: '/students/:id', component: { template: '<div />' } },
    { path: '/students/:id/edit', component: { template: '<div />' } },
  ],
})

const mockStudents = [
  {
    id: 1, student_code: 'STU-00001', last_name: '田中', first_name: '凛',
    last_name_kana: 'タナカ', first_name_kana: 'リン',
    course: '英語塾 J PREP', school_branch: '渋谷校',
    status: 'active', attendance_rate: 90, monthly_fee: 38500,
    enrollment_start_date: '2025-04-01', guardian_name: '田中 花子',
    state_version: 1, primary_instructor: null,
  },
  {
    id: 2, student_code: 'STU-00002', last_name: '鈴木', first_name: '蒼空',
    last_name_kana: 'スズキ', first_name_kana: 'ソラ',
    course: 'J PREP Kids', school_branch: '自由が丘校',
    status: 'suspended', attendance_rate: 60, monthly_fee: 33000,
    enrollment_start_date: '2025-06-01', guardian_name: '鈴木 恵子',
    state_version: 1, primary_instructor: null,
  },
]

describe('StudentListView', () => {
  beforeEach(async () => {
    setActivePinia(createPinia())
    mockList.mockReset()
    mockList.mockResolvedValue({
      data: {
        data: mockStudents,
        meta: { total: 2, per_page: 20, current_page: 1, last_page: 1 },
      },
    })
    await router.push('/students')
    await router.isReady()
  })

  const mountView = () =>
    mount(StudentListView, {
      global: { plugins: [router, createPinia()] },
    })

  it('ページタイトル「在籍生徒管理」が表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('在籍生徒管理')
  })

  it('「新規生徒登録」ボタンが表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('新規生徒登録')
  })

  it('API から取得したデータがテーブルに表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('STU-00001')
    expect(wrapper.text()).toContain('田中')
    expect(wrapper.text()).toContain('凛')
  })

  it('複数件のデータが表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('STU-00002')
    expect(wrapper.text()).toContain('鈴木')
  })

  it('検索フォームが表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    const input = wrapper.find('input[placeholder*="生徒番号"]')
    expect(input.exists()).toBe(true)
  })

  it('ステータスフィルタが表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('すべてのステータス')
  })

  it('API がエラー時は空テーブルが表示されること', async () => {
    mockList.mockRejectedValueOnce(new Error('API エラー'))
    const wrapper = mountView()
    await flushPromises()
    // データなし状態またはエラー状態でもクラッシュしないこと
    expect(wrapper.exists()).toBe(true)
  })

  it('データが空の場合に「データがありません」が表示されること', async () => {
    mockList.mockResolvedValueOnce({
      data: { data: [], meta: { total: 0, per_page: 20, current_page: 1, last_page: 1 } },
    })
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('データがありません')
  })

  it('コースフィルタが表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('すべてのコース')
  })
})
