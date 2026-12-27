<template>
  <div v-if="loading" class="loading-spinner"><div class="spinner"></div></div>
  <div v-else-if="user">
    <div class="d-flex align-items-center gap-3 mb-4">
      <RouterLink :to="`/users/${user.id}`" class="btn btn-secondary">← 戻る</RouterLink>
      <h1 class="page-title">ユーザー編集 ― {{ user.full_name }}</h1>
    </div>

    <form @submit.prevent="submit">
      <div class="crm-card mb-3">
        <div class="form-section-title">基本情報</div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">氏名（姓）</label>
            <input v-model="form.last_name_kanji" class="form-control" />
          </div>
          <div class="col-md-6">
            <label class="form-label">氏名（名）</label>
            <input v-model="form.first_name_kanji" class="form-control" />
          </div>
          <div class="col-md-6">
            <label class="form-label">フリガナ（姓）</label>
            <input v-model="form.last_name_kana" class="form-control" />
          </div>
          <div class="col-md-6">
            <label class="form-label">フリガナ（名）</label>
            <input v-model="form.first_name_kana" class="form-control" />
          </div>
          <div class="col-md-6">
            <label class="form-label">電話番号</label>
            <input v-model="form.phone" class="form-control" />
          </div>
          <div class="col-md-6">
            <label class="form-label">所属校舎</label>
            <select v-model="form.branch_id" class="form-select">
              <option value="本部">本部</option>
              <option value="渋谷校">渋谷校</option>
              <option value="自由が丘校">自由が丘校</option>
              <option value="たまプラーザ校">たまプラーザ校</option>
              <option value="中野校">中野校</option>
              <option value="横浜校">横浜校</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">役職</label>
            <input v-model="form.job_title" class="form-control" />
          </div>
          <div class="col-md-6">
            <label class="form-label">部署</label>
            <input v-model="form.department" class="form-control" />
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
          <div class="col-12">
            <label class="form-label">管理メモ</label>
            <textarea v-model="form.admin_note" class="form-control" rows="3"></textarea>
          </div>
        </div>
      </div>

      <div v-if="errors.length" class="alert alert-danger" style="font-size:13px;">
        <div v-for="e in errors" :key="e">{{ e }}</div>
      </div>

      <div class="d-flex justify-content-end gap-2">
        <RouterLink :to="`/users/${user.id}`" class="btn btn-secondary">キャンセル</RouterLink>
        <button type="submit" class="btn btn-primary" :disabled="submitting">
          {{ submitting ? '保存中...' : '保存する' }}
        </button>
      </div>
    </form>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { usersApi } from '@/api/users'
import { useToastStore } from '@/stores/toast'

const route = useRoute()
const router = useRouter()
const toast = useToastStore()
const loading = ref(false)
const submitting = ref(false)
const errors = ref<string[]>([])
const user = ref<Record<string, unknown> | null>(null)

const form = reactive({
  last_name_kanji: '', first_name_kanji: '',
  last_name_kana: '', first_name_kana: '',
  phone: '', branch_id: '', job_title: '', department: '',
  locale: 'ja', timezone: 'Asia/Tokyo', admin_note: '',
  state_version: 1,
})

async function load() {
  loading.value = true
  try {
    const res = await usersApi.get(Number(route.params.id))
    const d = res.data.data
    user.value = { ...d, full_name: `${d.last_name_kanji ?? ''} ${d.first_name_kanji ?? ''}`.trim() }
    Object.assign(form, {
      last_name_kanji: d.last_name_kanji, first_name_kanji: d.first_name_kanji,
      last_name_kana: d.last_name_kana, first_name_kana: d.first_name_kana,
      phone: d.phone ?? '', branch_id: d.branch_id ?? '', job_title: d.job_title ?? '',
      department: d.department ?? '', locale: d.locale ?? 'ja', timezone: d.timezone ?? 'Asia/Tokyo',
      admin_note: d.admin_note ?? '', state_version: d.state_version,
    })
  } finally { loading.value = false }
}

async function submit() {
  errors.value = []
  submitting.value = true
  try {
    await usersApi.update(Number(route.params.id), { ...form })
    toast.success('ユーザー情報を更新しました')
    router.push(`/users/${route.params.id}`)
  } catch (e: unknown) {
    const err = e as { response?: { data?: { error?: { details?: Record<string, string[]> } } } }
    errors.value = Object.values(err.response?.data?.error?.details ?? {}).flat()
    if (!errors.value.length) errors.value = ['更新に失敗しました']
  } finally { submitting.value = false }
}

onMounted(load)
</script>
