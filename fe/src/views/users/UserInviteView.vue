<template>
  <div>
    <div class="d-flex align-items-center gap-3 mb-3">
      <button class="btn btn-secondary btn-sm" @click="$router.push('/users')">← 一覧に戻る</button>
      <h1 class="page-title">ユーザーを招待する</h1>
    </div>

    <form @submit.prevent="submit">
      <div class="crm-card mb-3">
        <div class="form-section-title">ユーザー情報</div>
        <div class="row g-3">
          <div class="col-md-3">
            <label class="form-label">氏名（姓）<span class="required">*</span></label>
            <input v-model="form.last_name_kanji" class="form-control" placeholder="荒木" required />
          </div>
          <div class="col-md-3">
            <label class="form-label">氏名（名）<span class="required">*</span></label>
            <input v-model="form.first_name_kanji" class="form-control" placeholder="誠" required />
          </div>
          <div class="col-md-3">
            <label class="form-label">フリガナ（姓）<span class="required">*</span></label>
            <input v-model="form.last_name_kana" class="form-control" placeholder="アラキ" required />
          </div>
          <div class="col-md-3">
            <label class="form-label">フリガナ（名）<span class="required">*</span></label>
            <input v-model="form.first_name_kana" class="form-control" placeholder="マコト" required />
          </div>
          <div class="col-md-6">
            <label class="form-label">メールアドレス<span class="required">*</span></label>
            <input v-model="form.email" type="email" class="form-control" placeholder="araki@jprep.co.jp" required />
          </div>
          <div class="col-md-3">
            <label class="form-label">所属校舎<span class="required">*</span></label>
            <select v-model="form.branch_id" class="form-select" required>
              <option value="">選択してください</option>
              <option value="本部">本部</option>
              <option value="渋谷校">渋谷校</option>
              <option value="自由が丘校">自由が丘校</option>
              <option value="吉祥寺校">吉祥寺校</option>
              <option value="二子玉川校">二子玉川校</option>
              <option value="目黒校">目黒校</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">ロール<span class="required">*</span></label>
            <select v-model="form.role_id" class="form-select" required>
              <option value="">選択してください</option>
              <option value="system_admin">システム管理者</option>
              <option value="head_admin">本部管理者</option>
              <option value="branch_admin">校舎管理者</option>
              <option value="staff">教室スタッフ</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">役職</label>
            <input v-model="form.job_title" class="form-control" placeholder="校舎長" />
          </div>
        </div>
      </div>

      <div class="crm-card mb-3">
        <div class="form-section-title">招待設定</div>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">招待メール送信タイミング</label>
            <select v-model="form.invite_timing" class="form-select">
              <option value="now">今すぐ送信する</option>
              <option value="scheduled">送信日時を指定する</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">表示言語</label>
            <select v-model="form.locale" class="form-select">
              <option value="ja">日本語</option>
              <option value="en">English</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">タイムゾーン</label>
            <select v-model="form.timezone" class="form-select">
              <option value="Asia/Tokyo">Asia/Tokyo（UTC+9）</option>
              <option value="UTC">UTC</option>
            </select>
          </div>
        </div>
      </div>

      <div v-if="errorMsg" class="alert alert-danger" style="font-size:13px;">{{ errorMsg }}</div>

      <div class="d-flex gap-2 justify-content-end">
        <button type="button" class="btn btn-secondary" @click="$router.push('/users')">キャンセル</button>
        <button type="submit" class="btn btn-primary" :disabled="submitting">招待を送信する</button>
      </div>
    </form>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { usersApi } from '@/api/users'
import { useToastStore } from '@/stores/toast'

const router = useRouter()
const toast = useToastStore()
const submitting = ref(false)
const errorMsg = ref('')

const form = ref({
  last_name_kanji: '',
  first_name_kanji: '',
  last_name_kana: '',
  first_name_kana: '',
  email: '',
  branch_id: '',
  role_id: '',
  job_title: '',
  invite_timing: 'now',
  locale: 'ja',
  timezone: 'Asia/Tokyo',
})

async function submit() {
  errorMsg.value = ''
  submitting.value = true
  try {
    const idempotency_key = crypto.randomUUID()
    await usersApi.invite({ ...form.value, idempotency_key })
    toast.success('招待メールを送信しました')
    router.push('/users')
  } catch (err: any) {
    errorMsg.value = err.response?.data?.error?.message ?? '招待の送信に失敗しました'
  } finally {
    submitting.value = false
  }
}
</script>
