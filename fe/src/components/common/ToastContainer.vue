<template>
  <div class="toast-container">
    <div
      v-for="toast in toastStore.toasts"
      :key="toast.id"
      :class="['crm-toast', `toast-${toast.type}`]"
    >
      <span>{{ toastIcon(toast.type) }}</span>
      <span>{{ toast.message }}</span>
      <button @click="toastStore.remove(toast.id)" style="margin-left:auto;border:none;background:none;cursor:pointer;color:inherit;">✕</button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useToastStore } from '@/stores/toast'
const toastStore = useToastStore()
function toastIcon(type: string) {
  return { success: '✓', error: '✕', warning: '⚠', info: 'ℹ' }[type] ?? 'ℹ'
}
</script>