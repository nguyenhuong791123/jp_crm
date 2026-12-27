import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { createRouter, createMemoryHistory } from 'vue-router'

const mockList = vi.fn()
const mockChangeStatus = vi.fn()
vi.mock('@/api/guardians', () => ({
  guardiansApi: { list: mockList, changeStatus: mockChangeStatus },
}))
vi.mock('@/stores/toast', () => ({
  useToastStore: () => ({ success: vi.fn(), error: vi.fn() }),
}))
vi.mock('@/styles/main.scss', () => ({}))

import GuardianListView from './GuardianListView.vue'

const router = createRouter({
  history: createMemoryHistory(),
  routes: [
    { path: '/guardians', component: GuardianListView },
    { path: '/guardians/new', component: { template: '<div />' } },
    { path: '/guardians/:id', component: { template: '<div />' } },
    { path: '/guardians/:id/edit', component: { template: '<div />' } },
  ],
})

const mockGuardians = [
  {
    id: 1, guardian_code: 'GRD-2026-00001',
    last_name: '石川', first_name: '恵美',
    last_name_kana: 'イシカワ', first_name_kana: 'エミ',
    phone_primary: '090-1234-5678',
    email_primary: 'emi@example.com',
    school: '渋谷校', students_count: 1,
    consent_status: 'consented',
    consent_date: '2026-01-15',
    deletion_requested_at: null,
    created_at: '2026-01-01', updated_at: '2026-01-15',
    state_version: 1,
  },
  {
    id: 2, guardian_code: 'GRD-2026-00002',
    last_name: '中村', first_name: '美咲',
    last_name_kana: 'ナカムラ', first_name_kana: 'ミサキ',
    phone_primary: '090-9876-5432',
    email_primary: 'misaki@example.com',
    school: '自由が丘校', students_count: 2,
    consent_status: 'registered',
    consent_date: null,
    deletion_requested_at: null,
    created_at: '2026-02-01', updated_at: '2026-02-01',
    state_version: 1,
  },
]

describe('GuardianListView', () => {
  beforeEach(async () => {
    setActivePinia(createPinia())
    mockList.mockReset()
    mockList.mockResolvedValue({
      data: {
        data: mockGuardians,
        meta: { total: 2, per_page: 20, current_page: 1, last_page: 1 },
      },
    })
    await router.push('/guardians')
    await router.isReady()
  })

  const mountView = () =>
    mount(GuardianListView, {
      global: { plugins: [router, createPinia()] },
    })

  it('ページタイトル「保護者管理」が表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('保護者管理')
  })

  it('「保護者を新規登録」ボタンが表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('保護者を新規登録')
  })

  it('保護者一覧が表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('GRD-2026-00001')
    expect(wrapper.text()).toContain('石川')
  })

  it('同意ステータスフィルタが表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('すべての同意状態')
  })

  it('データが空の場合「データがありません」が表示されること', async () => {
    mockList.mockResolvedValueOnce({
      data: { data: [], meta: { total: 0, per_page: 20, current_page: 1, last_page: 1 } },
    })
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('データがありません')
  })

  it('複数件の保護者が表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('石川')
    expect(wrapper.text()).toContain('中村')
  })

  it('検索フォームが表示されること', async () => {
    const wrapper = mountView()
    await flushPromises()
    const input = wrapper.find('input[placeholder*="保護者氏名"]')
    expect(input.exists()).toBe(true)
  })
})
