import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import CellRenderer from './CellRenderer.vue'

// StatusBadge をスタブ化
const stubs = {
  StatusBadge: {
    template: '<span class="status-badge-stub">{{ label }}</span>',
    props: ['label', 'tone'],
  },
}

describe('CellRenderer', () => {
  it('type=text の場合はテキストをそのまま表示すること', () => {
    const wrapper = mount(CellRenderer, {
      props: { type: 'text', value: 'テスト値' },
      global: { stubs },
    })
    expect(wrapper.text()).toContain('テスト値')
  })

  it('type=money の場合は ¥ とカンマ区切りで表示すること', () => {
    const wrapper = mount(CellRenderer, {
      props: { type: 'money', value: 38500 },
      global: { stubs },
    })
    expect(wrapper.text()).toContain('¥38,500')
  })

  it('type=money で value=0 の場合は ¥0 を表示すること', () => {
    const wrapper = mount(CellRenderer, {
      props: { type: 'money', value: 0 },
      global: { stubs },
    })
    expect(wrapper.text()).toContain('¥0')
  })

  it('type=date の場合は YYYY/MM/DD 形式で表示すること', () => {
    const wrapper = mount(CellRenderer, {
      props: { type: 'date', value: '2026-04-01' },
      global: { stubs },
    })
    expect(wrapper.text()).toContain('2026/04/01')
  })

  it('type=date で value が null の場合は - を表示すること', () => {
    const wrapper = mount(CellRenderer, {
      props: { type: 'date', value: null },
      global: { stubs },
    })
    expect(wrapper.text()).toContain('-')
  })

  it('type=date で ISO 日時文字列を受け取った場合は日付部分のみ表示すること', () => {
    const wrapper = mount(CellRenderer, {
      props: { type: 'date', value: '2026-04-01T10:30:00Z' },
      global: { stubs },
    })
    expect(wrapper.text()).toContain('2026/04/01')
  })

  it('type=number の場合はカンマ区切りで表示すること', () => {
    const wrapper = mount(CellRenderer, {
      props: { type: 'number', value: 1234 },
      global: { stubs },
    })
    expect(wrapper.text()).toContain('1,234')
  })

  it('type=code の場合は code-badge クラスの要素が表示されること', () => {
    const wrapper = mount(CellRenderer, {
      props: { type: 'code', value: 'STU-00001' },
      global: { stubs },
    })
    expect(wrapper.find('.code-badge').exists()).toBe(true)
    expect(wrapper.find('.code-badge').text()).toBe('STU-00001')
  })

  it('type=user の場合はアバターとテキストが表示されること', () => {
    const wrapper = mount(CellRenderer, {
      props: { type: 'user', value: '山田 太郎' },
      global: { stubs },
    })
    expect(wrapper.find('.user-chip').exists()).toBe(true)
    expect(wrapper.find('.avatar').text()).toBe('山')
    expect(wrapper.text()).toContain('山田 太郎')
  })

  it('type=progress の場合はプログレスバーが表示されること', () => {
    const wrapper = mount(CellRenderer, {
      props: { type: 'progress', value: 75 },
      global: { stubs },
    })
    expect(wrapper.find('.progress-cell').exists()).toBe(true)
    expect(wrapper.text()).toContain('75%')
  })

  it('type=status の場合は StatusBadge が描画されること', () => {
    const wrapper = mount(CellRenderer, {
      props: { type: 'status', value: 'active' },
      global: { stubs },
    })
    expect(wrapper.find('.status-badge-stub').exists()).toBe(true)
  })
})
