<template>
  <span :class="cellClass">
    <template v-if="type === 'status'">
      <StatusBadge :label="String(value ?? '')" :tone="statusTone(String(value ?? ''))" />
    </template>
    <template v-else-if="type === 'tag'">
      <span class="badge" style="background:var(--color-background);color:var(--color-text-primary);border:1px solid var(--color-border);font-size:11px;">{{ value }}</span>
    </template>
    <template v-else-if="type === 'user'">
      <div class="user-chip">
        <div class="avatar">{{ initials(String(value ?? '')) }}</div>
        <span>{{ value }}</span>
      </div>
    </template>
    <template v-else-if="type === 'progress'">
      <div class="progress-cell">
        <div class="bar-track">
          <div class="bar-fill" :style="{ width: `${Math.min(100, Number(value) || 0)}%`, background: progressColor(Number(value)) }"></div>
        </div>
        <span>{{ value }}%</span>
      </div>
    </template>
    <template v-else-if="type === 'money'">
      ¥{{ Number(value || 0).toLocaleString() }}
    </template>
    <template v-else-if="type === 'date'">
      {{ formatDate(String(value ?? '')) }}
    </template>
    <template v-else-if="type === 'code'">
      <span class="code-badge">{{ value }}</span>
    </template>
    <template v-else-if="type === 'number'">
      {{ Number(value || 0).toLocaleString() }}
    </template>
    <template v-else>
      {{ value }}
    </template>
  </span>
</template>

<script setup lang="ts">
import StatusBadge from './StatusBadge.vue'

defineProps<{ type: string; value: unknown }>()

const cellClass = ''

function initials(name: string): string {
  return name.charAt(0) || '?'
}

function formatDate(val: string): string {
  if (!val) return '-'
  return val.split('T')[0].replace(/-/g, '/')
}

function progressColor(val: number): string {
  if (val >= 90) return 'var(--color-primary)'
  if (val >= 75) return 'var(--color-warning)'
  return 'var(--color-danger)'
}

const STATUS_TONES: Record<string, string> = {
  // ユーザー
  invited: 'warning', active: 'primary', suspended: 'danger',
  deleted: 'neutral', invitation_expired: 'danger',
  // 生徒
  trial_applied: 'neutral', trial_done: 'warning', enrolled: 'primary',
  graduated: 'success', withdrawn: 'danger',
  // 保護者
  registered: 'warning', consented: 'primary', deletion_requested: 'danger',
  consent_revoked: 'danger',
  // 汎用
  success: 'success', warning: 'warning', danger: 'danger',
}

function statusTone(val: string): string {
  return STATUS_TONES[val] ?? 'neutral'
}
</script>