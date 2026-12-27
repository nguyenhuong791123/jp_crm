import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import ConfirmModal from './ConfirmModal.vue'

describe('ConfirmModal', () => {
  it('show=false の場合は表示されないこと', () => {
    const wrapper = mount(ConfirmModal, {
      props: { show: false, title: 'タイトル', message: 'メッセージ' },
    })
    expect(wrapper.find('.modal-overlay').exists()).toBe(false)
  })

  it('show=true の場合はタイトルとメッセージが表示されること', () => {
    const wrapper = mount(ConfirmModal, {
      props: { show: true, title: '削除確認', message: 'データを削除しますか？' },
    })
    expect(wrapper.find('.modal-overlay').exists()).toBe(true)
    expect(wrapper.find('.modal-title').text()).toBe('削除確認')
    expect(wrapper.text()).toContain('データを削除しますか？')
  })

  it('確認ボタンクリックで confirm イベントが発火すること', async () => {
    const wrapper = mount(ConfirmModal, {
      props: { show: true, title: '確認', message: '実行しますか？', confirmLabel: '実行する' },
    })
    const confirmBtn = wrapper.findAll('button').find(b => b.text() === '実行する')
    expect(confirmBtn).toBeDefined()
    await confirmBtn!.trigger('click')
    expect(wrapper.emitted('confirm')).toBeTruthy()
  })

  it('キャンセルボタンクリックで cancel イベントが発火すること', async () => {
    const wrapper = mount(ConfirmModal, {
      props: { show: true, title: '確認', message: '実行しますか？' },
    })
    const cancelBtn = wrapper.findAll('button').find(b => b.text() === 'キャンセル')
    expect(cancelBtn).toBeDefined()
    await cancelBtn!.trigger('click')
    expect(wrapper.emitted('cancel')).toBeTruthy()
  })

  it('✕ ボタンクリックで cancel イベントが発火すること', async () => {
    const wrapper = mount(ConfirmModal, {
      props: { show: true, title: '確認', message: '実行しますか？' },
    })
    const closeBtn = wrapper.find('.modal-close')
    await closeBtn.trigger('click')
    expect(wrapper.emitted('cancel')).toBeTruthy()
  })

  it('confirmVariant=danger の場合は btn-danger クラスが付くこと', () => {
    const wrapper = mount(ConfirmModal, {
      props: { show: true, title: '削除', message: '削除しますか？', confirmLabel: '削除する', confirmVariant: 'danger' },
    })
    const btn = wrapper.findAll('button').find(b => b.text() === '削除する')
    expect(btn?.classes()).toContain('btn-danger')
  })

  it('confirmVariant 未指定の場合は btn-primary クラスが付くこと', () => {
    const wrapper = mount(ConfirmModal, {
      props: { show: true, title: '確認', message: '実行しますか？', confirmLabel: '実行' },
    })
    const btn = wrapper.findAll('button').find(b => b.text() === '実行')
    expect(btn?.classes()).toContain('btn-primary')
  })

  it('オーバーレイクリックで cancel イベントが発火すること', async () => {
    const wrapper = mount(ConfirmModal, {
      props: { show: true, title: '確認', message: '実行しますか？' },
    })
    await wrapper.find('.modal-overlay').trigger('click')
    expect(wrapper.emitted('cancel')).toBeTruthy()
  })
})
