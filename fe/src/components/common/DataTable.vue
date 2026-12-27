<template>
  <div>
    <!-- 一括操作バー -->
    <div v-if="selected.length > 0 && bulkActions.length > 0" class="bulk-action-bar">
      <span>{{ selected.length }}件選択中</span>
      <button
        v-for="action in bulkActions"
        :key="action.label"
        class="btn btn-sm btn-secondary"
        @click="$emit('bulk-action', action.key, selected)"
      >{{ action.label }}</button>
    </div>

    <div class="table-responsive">
      <table class="crm-table">
        <thead>
          <tr>
            <th v-if="selectable" style="width:40px;">
              <input type="checkbox" :checked="allSelected" @change="toggleAll" />
            </th>
            <th
              v-for="col in columns"
              :key="col.key"
              @click="col.sortable !== false && onSort(col.key)"
              :style="col.width ? `width:${col.width}` : ''"
            >
              {{ col.label }}
              <span v-if="sortBy === col.key">{{ sortDir === 'asc' ? '↑' : '↓' }}</span>
            </th>
            <th v-if="rowActions.length > 0" style="width:120px;"></th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="loading">
            <td :colspan="colSpan">
              <div class="loading-spinner"><div class="spinner"></div></div>
            </td>
          </tr>
          <tr v-else-if="rows.length === 0">
            <td :colspan="colSpan">
              <div class="empty-state">
                <div class="empty-icon">📋</div>
                <div class="empty-title">データがありません</div>
                <div class="empty-desc">条件を変更して再検索してください</div>
              </div>
            </td>
          </tr>
          <tr
            v-else
            v-for="row in rows"
            :key="(row as Record<string, unknown>)[rowKey] as string"
            @click="$emit('row-click', row)"
          >
            <td v-if="selectable" @click.stop>
              <input
                type="checkbox"
                :checked="selected.includes((row as Record<string, unknown>)[rowKey])"
                @change="toggleRow((row as Record<string, unknown>)[rowKey])"
              />
            </td>
            <td v-for="col in columns" :key="col.key">
              <slot :name="`cell-${col.key}`" :row="row" :value="(row as Record<string, unknown>)[col.key]">
                <CellRenderer :type="col.type ?? 'text'" :value="(row as Record<string, unknown>)[col.key]" />
              </slot>
            </td>
            <td v-if="rowActions.length > 0" @click.stop>
              <div class="d-flex gap-1 justify-content-end">
                <button
                  v-for="action in rowActions"
                  :key="action.label"
                  :class="['btn btn-sm', action.variant === 'danger' ? 'btn-outline-danger' : 'btn-outline-secondary']"
                  style="font-size:11px;padding:2px 8px;"
                  @click="$emit('row-action', action.key, row)"
                >{{ action.label }}</button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- ページネーション -->
    <div v-if="meta && meta.last_page > 1" class="crm-pagination">
      <span>全{{ meta.total }}件中 {{ (meta.current_page - 1) * meta.per_page + 1 }}〜{{ Math.min(meta.current_page * meta.per_page, meta.total) }}件</span>
      <div class="pagination-controls">
        <button :disabled="meta.current_page <= 1" @click="$emit('page-change', meta.current_page - 1)">‹</button>
        <button
          v-for="p in pageNumbers"
          :key="p"
          :class="{ active: p === meta.current_page }"
          @click="$emit('page-change', p)"
        >{{ p }}</button>
        <button :disabled="meta.current_page >= meta.last_page" @click="$emit('page-change', meta.current_page + 1)">›</button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts" generic="T extends object">
import { ref, computed } from 'vue'
import CellRenderer from './CellRenderer.vue'

interface Column { key: string; label: string; type?: string; sortable?: boolean; width?: string }
interface BulkAction { key: string; label: string }
interface RowAction { key: string; label: string; variant?: string }
interface Meta { total: number; per_page: number; current_page: number; last_page: number }

const props = defineProps<{
  columns: Column[]
  rows: T[]
  loading?: boolean
  selectable?: boolean
  bulkActions?: BulkAction[]
  rowActions?: RowAction[]
  rowKey?: string
  meta?: Meta
  sortBy?: string
  sortDir?: string
}>()

const emit = defineEmits<{
  'row-click': [row: T]
  'row-action': [key: string, row: T]
  'bulk-action': [key: string, selected: unknown[]]
  'sort': [key: string, dir: string]
  'page-change': [page: number]
}>()

const selected = ref<unknown[]>([])
const bulkActions = computed(() => props.bulkActions ?? [])
const rowActions = computed(() => props.rowActions ?? [])
const rowKey = computed(() => props.rowKey ?? 'id')

const colSpan = computed(() => {
  let n = props.columns.length
  if (props.selectable) n++
  if (rowActions.value.length > 0) n++
  return n
})

const allSelected = computed(() =>
  props.rows.length > 0 && props.rows.every(r => selected.value.includes((r as Record<string, unknown>)[rowKey.value]))
)

function toggleAll() {
  if (allSelected.value) selected.value = []
  else selected.value = props.rows.map(r => (r as Record<string, unknown>)[rowKey.value])
}

function toggleRow(id: unknown) {
  const idx = selected.value.indexOf(id)
  if (idx === -1) selected.value.push(id)
  else selected.value.splice(idx, 1)
}

function onSort(key: string) {
  const dir = props.sortBy === key && props.sortDir === 'asc' ? 'desc' : 'asc'
  emit('sort', key, dir)
}

const pageNumbers = computed(() => {
  if (!props.meta) return []
  const { current_page, last_page } = props.meta
  const pages: number[] = []
  const start = Math.max(1, current_page - 2)
  const end = Math.min(last_page, current_page + 2)
  for (let i = start; i <= end; i++) pages.push(i)
  return pages
})
</script>