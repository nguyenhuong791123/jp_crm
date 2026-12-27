import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import StatusBadge from './StatusBadge.vue'

describe('StatusBadge', () => {
  it('label テキストが表示されること', () => {
    const wrapper = mount(StatusBadge, { props: { label: '受講中', tone: 'primary' } })
    expect(wrapper.text()).toBe('受講中')
  })

  it('tone に応じた CSS クラスが付与されること', () => {
    const wrapper = mount(StatusBadge, { props: { label: '有効', tone: 'success' } })
    expect(wrapper.classes()).toContain('tone-success')
    expect(wrapper.classes()).toContain('status-badge')
  })

  it('tone: danger クラスが付与されること', () => {
    const wrapper = mount(StatusBadge, { props: { label: '退会', tone: 'danger' } })
    expect(wrapper.classes()).toContain('tone-danger')
  })

  it('tone: warning クラスが付与されること', () => {
    const wrapper = mount(StatusBadge, { props: { label: '休会', tone: 'warning' } })
    expect(wrapper.classes()).toContain('tone-warning')
  })

  it('tone: neutral クラスが付与されること', () => {
    const wrapper = mount(StatusBadge, { props: { label: '体験申込', tone: 'neutral' } })
    expect(wrapper.classes()).toContain('tone-neutral')
  })

  it('空文字の label でも描画されること', () => {
    const wrapper = mount(StatusBadge, { props: { label: '', tone: 'neutral' } })
    expect(wrapper.exists()).toBe(true)
  })
})
