<template>
  <div>
    <div class="d-flex align-items-center gap-3 mb-4">
      <RouterLink to="/users" class="btn btn-secondary">← 戻る</RouterLink>
      <h1 class="page-title">ユーザーを招待する</h1>
    </div>

    <form @submit.prevent="submit">
      <!-- 基本情報 -->
      <div class="crm-card mb-3">
        <div class="form-section-title">基本情報</div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">氏名（姓）<span class="required">*</span></label>
            <input v-model="form.last_name_kanji" class="form-control" placeholder="例：荒木" required />
          </div>
          <div class="col-md-6">
            <label class="form-label">氏名（名）<span class="required">*</span></label>
            <input v-model="form.first_name_kanji" class="form-control" placeholder="例：誠" required />
          </div>
          <div class="col-md-6">
            <label class="form-label">フリガナ（姓）<span class="required">*</span></label>
            <input v-model="form.last_name_kana" class="form-control" placeholder="例：アラキ" required />
          </div>
          <div class="col-md-6">
            <label class="form-label">フリガナ（名）<span class="required">*</span></label>
            <input v-model="form.first_name_kana" class="form-control" placeholder="例：マコト" required />
          </div>
          <div class="col-md-6">
            <label class="form-label">メールアドレス<span class="required">*</span></label>
            <input v-model="form.email" type="email" class="form-control" placeholder="例：araki.makoto@jprep.co.jp" required />
            <div class="form-hint">招待メールがこのアドレスへ送信されます。</div>
          </div>
          <div class="col-md-6">
            <label class="form-label">電話番号</label>
            <input v-model="form.phone" class="form-control" placeholder="例：090-1234-5678" />
          </div>
        </div>
      </div>

      <!-- 所属・役職 -->
      <div class="crm-card mb-3">
        <div class="form-section-title">所属・役職</div>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">所属校舎<span class="required">*</span></label>
            <select v-model="form.branch_id" class="form-select" required>
              <option value="">選択してください</option>
              <option value="本部">本部</option>
              <option value="渋谷校">渋谷校</option>
              <option value="自由が丘校">自由が丘校</option>
              <option value="たまプラーザ校">たまプラーザ校</option>
              <option value="中野校">中野校</option>
              <option value="横浜校">横浜校</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">役職</label>
            <input v-model="form.job_title" class="form-control" placeholder="例：フロントスタッフ" />
          </div>
          <div class="col-md-4">
            <label class="form-label">部署</label>
            <input v-model="form.department" class="form-control" placeholder="例：教務部" />
          </div>
        </div>
      </div>

      <!-- ロール・権限 -->
      <div class="crm-card mb-3">
        <div class="form-section-title">ロール・権限</div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">ロール<span class="required">*</span></label>
            <select v-model="form.role_id" class="form-select" required>
              <option value="">選択してください</option>
              <option value="staff">教室スタッフ</option>
              <option value="branch_admin">校舎管理者</option>
              <option value="head_admin">本部管理者</option>
              <option value="system_admin">システム管理者</option>
            </select>
            <div class="form-hint">ロールによってシステム上の操作権限が決まります。</div>
          </div>
        </div>
      </div>

      <!-- 招待設定 -->
      <div class="crm-card mb-3">
        <div class="form-section-title">招待設定</div>
        <div class="row g-3">
          <div class="col-12">
            <label class="form-label">招待メール送信タイミング<span class="required">*</span></label>
            <div class="d-flex gap-3">
              <label><input type="radio" v-model="form.invite_timing" value="now" /> 今すぐ送信する</label>
              <label><input type="radio" v-model="form.invite_timing" value="scheduled" /> 送信日時を指定する</label>
            </div>
          </div>
          <div class="col-md-6" v-if="form.invite_timing === 'scheduled'">
            <label class="form-label">招待メール送信予定日時<span class="required">*</span></label>
            <input v-model="form.invite_scheduled_at" type="datetime-local" class="form-control" />
          </div>
          <div class="col-12">
            <label class="form-label">招待メッセージ（任意）</label>
            <textarea v-model="form.invite_message" class="form-control" rows="3" maxlength="200" placeholder="例：J PREP 新CRMシステムへようこそ。"></textarea>
          </div>
        </div>
      </div>

      <!-- 通知・表示設定 -->
      <div class="crm-card mb-3">
        <div class="form-section-title">通知・表示設定</div>
        <div class="row g-3">
          <div class="col-md-3">
            <label class="form-label">表示言語<span class="required">*</span></label>
            <select v-model="form.locale" class="form-select">
              <option value="ja">日本語</option>
              <option value="en">English</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">タイムゾーン<span class="required">*</span></label>
            <select v-model="form.timezone" class="form-select">
              <option value="Asia/Tokyo">Asia/Tokyo（UTC+9）</option>
              <option value="UTC">UTC</option>
            </select>
          </div>
          <div class="col-md-3 d-flex align-items-end">
            <div class="form-check form-switch">
              <input v-model="form.notify_email" class="form-check-input" type="checkbox" id="notifyEmail" />
              <label class="form-check-label" for="notifyEmail">メール通知</label>
            </div>
          </div>
          <div class="col-md-3 d-flex align-items-end">
            <div class="form-check form-switch">
              <input v-model="form.notify_in_app" class="form-check-input" type="checkbox" id="notifyApp" />
              <label class="form-check-label" for="notifyApp">アプリ内通知</label>
            </div>
          </div>
        </div>
      </div>

      <!-- 管理メモ -->
      <div class="crm-card mb-4">
        <div class="form-section-title">備考・管理メモ</div>
        <div class="row g-3">
          <div class="col-12">
            <label class="form-label">管理メモ</label>
            <textarea v-model="form.admin_note" class="form-control" rows="3" maxlength="500" placeholder="社内向けメモ（ユーザー本人には表示されません）"></textarea>
          </div>
          <div class="col-12">
            <label class="form-label">重複送信防止キー</label>
            <input :value="form.idempotency_key" class="form-control" readonly style="font-size:11px;color:var(--color-text-secondary);" />
            <div class="form-hint">自動生成されます。変更不要です。</div>
          </div>
        </div>
      </div>

      <!-- エラー表示 -->
      <div v-if="errors.length" class="alert alert-danger mb-3" style="font-size:13px;">
        <div v-for="e in errors" :key="e">{{ e }}</div>
      </div>

      <div class="d-flex justify-content-end gap-2">
        <RouterLink to="/users" class="btn btn-secondary">キャンセル</RouterLink>
        <button type="submit" class="btn btn-primary" :disabled="submitting">
          {{ submitting ? '送信中...' : '招待を送信する' }}
        </button>
      </div>
    </form>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { usersApi } from '@/api/users'
import { useToastStore } from '@/stores/toast'

const router = useRouter()
const toast = useToastStore()
const submitting = ref(false)
const errors = ref<string[]>([])

function uuid4() {
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
    const r = Math.random() * 16 | 0
    return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16)
  })
}

const form = reactive({
  last_name_kanji: '', first_name_kanji: '',
  last_name_kana: '', first_name_kana: '',
  email: '', phone: '',
  branch_id: '', job_title: '', department: '',
  role_id: 'staff',
  invite_timing: 'now', invite_scheduled_at: '', invite_message: '',
  notify_email: true, notify_in_app: true,
  locale: 'ja', timezone: 'Asia/Tokyo',
  admin_note: '',
  idempotency_key: uuid4(),
})

async function submit() {
  errors.value = []
  submitting.value = true
  try {
    await usersApi.invite({ ...form })
    toast.success('招待メールを送信しました')
    router.push('/users')
  } catch (e: unknown) {
    const err = e as { response?: { data?: { error?: { details?: Record<string, string[]> } } } }
    const details = err.response?.data?.error?.details
    if (details) {
      errors.value = Object.values(details).flat()
    } else {
      errors.value = ['送信に失敗しました']
    }
  } finally {
    submitting.value = false
  }
}
</script>
