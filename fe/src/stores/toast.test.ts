import { describe, it, expect, beforeEach, vi } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import { useToastStore } from './toast'

describe('useToastStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.useFakeTimers()
  })

  it('初期状態ではトーストが空であること', () => {
    const store = useToastStore()
    expect(store.toasts).toHaveLength(0)
  })

  it('show() でトーストが追加されること', () => {
    const store = useToastStore()
    store.show('テストメッセージ', 'info')
    expect(store.toasts).toHaveLength(1)
    expect(store.toasts[0].message).toBe('テストメッセージ')
    expect(store.toasts[0].type).toBe('info')
  })

  it('success() でタイプ success のトーストが追加されること', () => {
    const store = useToastStore()
    store.success('成功しました')
    expect(store.toasts[0].type).toBe('success')
    expect(store.toasts[0].message).toBe('成功しました')
  })

  it('error() でタイプ error のトーストが追加されること', () => {
    const store = useToastStore()
    store.error('エラーが発生しました')
    expect(store.toasts[0].type).toBe('error')
  })

  it('warning() でタイプ warning のトーストが追加されること', () => {
    const store = useToastStore()
    store.warning('警告です')
    expect(store.toasts[0].type).toBe('warning')
  })

  it('remove() で指定 ID のトーストが削除されること', () => {
    const store = useToastStore()
    store.show('メッセージ1', 'info')
    store.show('メッセージ2', 'info')
    expect(store.toasts).toHaveLength(2)
    const id = store.toasts[0].id
    store.remove(id)
    expect(store.toasts).toHaveLength(1)
    expect(store.toasts[0].message).toBe('メッセージ2')
  })

  it('存在しない ID の remove() は何もしないこと', () => {
    const store = useToastStore()
    store.show('メッセージ', 'info')
    store.remove(99999)
    expect(store.toasts).toHaveLength(1)
  })

  it('duration 経過後にトーストが自動削除されること', () => {
    const store = useToastStore()
    store.show('自動削除', 'info', 2000)
    expect(store.toasts).toHaveLength(1)
    vi.advanceTimersByTime(2000)
    expect(store.toasts).toHaveLength(0)
  })

  it('複数のトーストが独立した ID を持つこと', () => {
    const store = useToastStore()
    store.show('A', 'info')
    store.show('B', 'success')
    store.show('C', 'error')
    const ids = store.toasts.map(t => t.id)
    const uniqueIds = new Set(ids)
    expect(uniqueIds.size).toBe(3)
  })
})
