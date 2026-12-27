<template>
  <div v-if="show" class="modal-overlay" @click.self="$emit('cancel')">
    <div class="modal-box modal-sm">
      <div class="modal-header">
        <span class="modal-title">{{ title }}</span>
        <button class="modal-close" @click="$emit('cancel')">✕</button>
      </div>
      <div class="modal-body">
        <p style="font-size:14px;">{{ message }}</p>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" @click="$emit('cancel')">キャンセル</button>
        <button :class="['btn', confirmVariant === 'danger' ? 'btn-danger' : 'btn-primary']" @click="$emit('confirm')">{{ confirmLabel }}</button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineProps<{
  show: boolean
  title: string
  message: string
  confirmLabel?: string
  confirmVariant?: string
}>()
defineEmits<{ confirm: []; cancel: [] }>()
</script>