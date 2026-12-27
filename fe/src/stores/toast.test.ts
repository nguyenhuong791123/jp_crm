import { describe, it, expect, beforeEach, vi } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import { useToastStore } from './toast'

describe('useToastStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.useFakeTimers()
  })

  it('success() でトーストが追加されること', () => {
    const store = useToastStore()
    store.success('成功メッセージ')
    expect(store.toasts).toHaveLength(1)
    expect(store.toasts[0].type).toBe('success')
    expect(store.toasts[0].message).toBe('成功メッセージ')
  })

  it('error() でトーストが追加されること', () => {
    const store = useToastStore()
    store.error('エラーメッセージ')
    expect(store.toasts[0].type).toBe('error')
  })

  it('warning() でトーストが追加されること', () => {
    const store = useToastStore()
    store.warning('警告メッセージ')
    expect(store.toasts[0].type).toBe('warning')
  })

  it('info() でトーストが追加されること', () => {
    const store = useToastStore()
    store.info('情報メッセージ')
    expect(store.toasts[0].type).toBe('info')
  })

  it('remove() でトーストが削除されること', () => {
    const store = useToastStore()
    store.success('テスト')
    const id = store.toasts[0].id
    store.remove(id)
    expect(store.toasts).toHaveLength(0)
  })

  it('一定時間後にトーストが自動削除されること', () => {
    const store = useToastStore()
    store.success('自動削除テスト')
    expect(store.toasts).toHaveLength(1)
    vi.advanceTimersByTime(4000)
    expect(store.toasts).toHaveLength(0)
  })

  it('複数のトーストを追加できること', () => {
    const store = useToastStore()
    store.success('メッセージ1')
    store.error('メッセージ2')
    store.warning('メッセージ3')
    expect(store.toasts).toHaveLength(3)
  })

  it('各トーストに一意のIDが付与されること', () => {
    const store = useToastStore()
    store.success('A')
    store.success('B')
    const ids = store.toasts.map(t => t.id)
    expect(new Set(ids).size).toBe(2)
  })
})
