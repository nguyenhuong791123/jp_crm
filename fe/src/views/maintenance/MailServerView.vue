<template>
  <div>
    <div class="d-flex align-items-center justify-content-between mb-3">
      <h1 class="page-title">メールサーバー設定</h1>
      <button class="btn btn-primary" @click="showCreateModal = true">＋ 追加</button>
    </div>

    <div class="crm-card mb-3">
      <div class="form-section-title">送信テスト</div>
      <div class="d-flex gap-2 align-items-center">
        <span :class="['status-badge', mailAvailable ? 'tone-primary' : 'tone-neutral']">
          {{ mailAvailable ? 'メールサーバー接続OK' : '未接続' }}
        </span>
        <button class="btn btn-secondary btn-sm" @click="checkStatus">ステータス確認</button>
      </div>
    </div>

    <div class="crm-card">
      <div v-if="loading" class="loading-spinner"><div class="spinner"></div></div>
      <div v-else-if="settings.length === 0" class="empty-state">
        <div class="empty-icon">📧</div>
        <div class="empty-title">メールサーバー設定がありません</div>
      </div>
      <table v-else class="crm-table">
        <thead>
          <tr>
            <th>名称</th>
            <th>ホスト</th>
            <th>ポート</th>
            <th>送信元</th>
            <th>デフォルト</th>
            <th>有効</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="s in settings" :key="s.id">
            <td>{{ s.name }}</td>
            <td><span class="code-badge">{{ s.host }}</span></td>
            <td>{{ s.port }}</td>
            <td>{{ s.from_address }}</td>
            <td>{{ s.is_default ? '✓' : '' }}</td>
            <td>
              <span :class="['status-badge', s.is_active ? 'tone-primary' : 'tone-neutral']">
                {{ s.is_active ? '有効' : '無効' }}
              </span>
            </td>
            <td>
              <button class="btn btn-secondary btn-sm" @click="testConnection(s.id)">接続テスト</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- 新規作成モーダル -->
    <div v-if="showCreateModal" class="modal-overlay" @click.self="showCreateModal = false">
      <div class="modal-box">
        <div class="modal-header">
          <span class="modal-title">メールサーバー追加</span>
          <button class="modal-close" @click="showCreateModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">名称 <span class="required">*</span></label>
            <input v-model="form.name" class="form-control" placeholder="例: 本番SMTPサーバー" />
          </div>
          <div class="row g-2 mb-3">
            <div class="col-8">
              <label class="form-label">ホスト <span class="required">*</span></label>
              <input v-model="form.host" class="form-control" placeholder="例: smtp.example.com" />
            </div>
            <div class="col-4">
              <label class="form-label">ポート <span class="required">*</span></label>
              <input v-model.number="form.port" type="number" class="form-control" placeholder="587" />
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">プロトコル</label>
            <select v-model="form.protocol" class="form-select">
              <option value="none">なし</option>
              <option value="ssl">SSL</option>
              <option value="tls">TLS</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">ユーザー名</label>
            <input v-model="form.username" class="form-control" />
          </div>
          <div class="mb-3">
            <label class="form-label">パスワード</label>
            <input v-model="form.password" type="password" class="form-control" />
          </div>
          <div class="mb-3">
            <label class="form-label">送信元アドレス</label>
            <input v-model="form.from_address" type="email" class="form-control" />
          </div>
          <div class="mb-3">
            <label class="form-label">送信元名</label>
            <input v-model="form.from_name" class="form-control" />
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="showCreateModal = false">キャンセル</button>
          <button class="btn btn-primary" :disabled="creating" @click="create">追加する</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { serverSettingsApi, mailApi } from '@/api/maintenance'
import { useToastStore } from '@/stores/toast'

const toast = useToastStore()
const settings = ref<any[]>([])
const loading = ref(true)
const mailAvailable = ref(false)
const showCreateModal = ref(false)
const creating = ref(false)
const form = ref({
  name: '', host: '', port: 587, protocol: 'tls',
  username: '', password: '', from_address: '', from_name: 'J PREP CRM',
})

async function load() {
  loading.value = true
  try {
    const res = await serverSettingsApi.list('mail')
    settings.value = res.data.data
  } catch {
    toast.error('メールサーバー設定の取得に失敗しました')
  } finally {
    loading.value = false
  }
}

async function checkStatus() {
  try {
    const res = await mailApi.status()
    mailAvailable.value = res.data.data.available
    toast.success(mailAvailable.value ? 'メールサーバーに接続できます' : 'メールサーバーに接続できません')
  } catch {
    toast.error('ステータス確認に失敗しました')
  }
}

async function testConnection(id: number) {
  try {
    await serverSettingsApi.test(id)
    toast.success('接続テスト成功')
  } catch {
    toast.error('接続テストに失敗しました')
  }
}

async function create() {
  if (!form.value.name || !form.value.host || !form.value.port) {
    toast.error('必須項目を入力してください')
    return
  }
  creating.value = true
  try {
    await serverSettingsApi.create({ ...form.value, kind: 'mail', is_default: false, is_active: true })
    toast.success('メールサーバー設定を追加しました')
    showCreateModal.value = false
    await load()
  } catch {
    toast.error('追加に失敗しました')
  } finally {
    creating.value = false
  }
}

onMounted(async () => {
  await load()
  await checkStatus()
})
</script>
