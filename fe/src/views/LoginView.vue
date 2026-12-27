<template>
  <div class="login-page" style="min-height:100vh;display:flex;align-items:center;justify-content:center;background:var(--color-background);">
    <div class="login-card" style="width:100%;max-width:400px;padding:2rem;">
      <div class="crm-card">
        <!-- ロゴ -->
        <div style="text-align:center;margin-bottom:2rem;">
          <div style="width:56px;height:56px;background:var(--color-primary);border-radius:12px;display:inline-flex;align-items:center;justify-content:center;color:#fff;font-size:24px;font-weight:700;margin-bottom:1rem;">J</div>
          <h1 style="font-size:20px;font-weight:700;margin:0;">J PREP 新CRMシステム</h1>
          <p style="font-size:13px;color:var(--color-text-secondary);margin-top:0.25rem;">スクール運営管理プラットフォーム</p>
        </div>

        <!-- デモログイン -->
        <div>
          <div style="font-size:13px;font-weight:600;color:var(--color-text-secondary);margin-bottom:1rem;text-align:center;">デモアカウントでログイン</div>
          <p style="font-size:12px;color:var(--color-text-secondary);text-align:center;margin-bottom:1.5rem;">ロールを選択してログインしてください</p>

          <div class="d-grid gap-2">
            <button
              v-for="role in demoRoles"
              :key="role.value"
              class="btn btn-secondary"
              style="text-align:left;padding:0.75rem 1rem;display:flex;align-items:center;gap:0.75rem;"
              :disabled="loading"
              @click="loginAs(role.value)"
            >
              <span style="font-size:18px;">{{ role.icon }}</span>
              <div>
                <div style="font-size:13px;font-weight:600;">{{ role.label }}</div>
                <div style="font-size:11px;color:var(--color-text-secondary);">{{ role.desc }}</div>
              </div>
            </button>
          </div>

          <div v-if="errorMsg" style="margin-top:1rem;padding:0.75rem;background:rgba(185,28,28,0.08);border-radius:8px;color:var(--color-danger);font-size:13px;">
            {{ errorMsg }}
          </div>

          <div v-if="loading" style="text-align:center;margin-top:1rem;">
            <div class="loading-spinner" style="padding:1rem;"><div class="spinner"></div></div>
          </div>
        </div>
      </div>

      <p style="text-align:center;font-size:11px;color:var(--color-text-secondary);margin-top:1rem;">
        © 2026 J PREP School Group. All rights reserved.
      </p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const loading = ref(false)
const errorMsg = ref('')

const demoRoles = [
  { value: 'system_admin', label: 'システム管理者', icon: '🛡️', desc: '全機能にアクセスできます' },
  { value: 'head_admin', label: '本部管理者', icon: '🏢', desc: '全校舎を管理できます' },
  { value: 'branch_admin', label: '校舎管理者', icon: '🏫', desc: '担当校舎を管理できます' },
  { value: 'staff', label: '教室スタッフ', icon: '👩‍🏫', desc: '生徒・保護者を閲覧できます' },
]

async function loginAs(role: string) {
  loading.value = true
  errorMsg.value = ''
  try {
    await auth.demoLogin(role)
    await router.push('/dashboard')
  } catch (err: any) {
    errorMsg.value = err.response?.data?.error?.message ?? 'ログインに失敗しました'
  } finally {
    loading.value = false
  }
}
</script>
