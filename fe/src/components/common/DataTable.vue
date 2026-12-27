<template>
  <div>
    <div v-if="loading" class="loading-spinner"><div class="spinner"></div></div>
    <div v-else-if="rows.length === 0" class="empty-state">
      <div class="empty-icon">📋</div>
      <div class="empty-title">データがありません</div>
    </div>
    <table v-else class="crm-table">
      <thead>
        <tr>
          <th v-for="col in columns" :key="col.key" @click="col.sortable ? $emit('sort', col.key) : undefined" :style="col.sortable ? 'cursor:pointer' : ''">
            {{ col.label }}
          </th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="row in rows" :key="(row as Record<string, unknown>)[rowKey] as string" @click="$emit('row-click', row)">
          <td v-for="col in columns" :key="col.key">
            <CellRenderer :type="col.type ?? 'text'" :value="(row as Record<string, unknown>)[col.key]" />
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup lang="ts" generic="T extends object">
import CellRenderer from './CellRenderer.vue'

defineProps<{
  columns: { key: string; label: string; type?: string; sortable?: boolean }[]
  rows: T[]
  rowKey: string
  loading?: boolean
}>()

defineEmits<{
  sort: [key: string]
  'row-click': [row: T]
}>()
</script>
