import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { createRouter, createMemoryHistory } from 'vue-router'

const mockList = vi.fn()
vi.mock('@/api/guardians', () => ({
  guardiansApi: { list: mockList },
}))
vi.mock('@/stores/toast', () => ({
  useToastStore: () => ({ error: vi.fn(), success: vi.fn() }),
}))

import GuardianListView from './GuardianListView.vue'

const router = createRouter({
  history: createMemoryHistory(),
  routes: [
    { path: '/guardians', component: GuardianListView },
    { path: '/guardians/:id', component: { template: '<div></div>' } },
    { path: '/guardians/new', component: { template: '<div></div>' } },
  ],
})

describe('GuardianListView', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    mockList.mockReset()
  })

  it('ページタイトルが表示されること', async () => {
    mockList.mockResolvedValueOnce({
      data: { data: [], meta: { total: 0, per_page: 20, current_page: 1, last_page: 1 } },
    })
    const wrapper = mount(GuardianListView, {
      global: { plugins: [createPinia(), router], stubs: { CellRenderer: true } },
    })
    await flushPromises()
    expect(wrapper.text()).toContain('保護者管理')
  })

  it('保護者一覧が表示されること', async () => {
    mockList.mockResolvedValueOnce({
      data: {
        data: [
          { id: 1, guardian_code: 'GRD-2026-00001', last_name: '石川', first_name: '恵美', last_name_kana: 'イシカワ', first_name_kana: 'エミ', relationship: '母', school: '渋谷校', phone_primary: '090-1234-5678', consent_status: 'consented', students_count: 1 },
        ],
        meta: { total: 1, per_page: 20, current_page: 1, last_page: 1 },
      },
    })
    const wrapper = mount(GuardianListView, {
      global: { plugins: [createPinia(), router], stubs: { CellRenderer: true } },
    })
    await flushPromises()
    expect(wrapper.text()).toContain('石川')
  })
})
