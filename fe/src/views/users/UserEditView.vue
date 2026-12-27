<template>
  <div>
    <div class="d-flex align-items-center gap-3 mb-3">
      <button class="btn btn-secondary btn-sm" @click="$router.back()">← 戻る</button>
      <h1 class="page-title">ユーザー情報 編集</h1>
    </div>

    <div v-if="loading" class="loading-spinner"><div class="spinner"></div></div>
    <form v-else @submit.prevent="submit">
      <div class="crm-card mb-3">
        <div class="form-section-title">基本情報</div>
        <div class="row g-3">
          <div class="col-md-3">
            <label class="form-label">氏名（姓）</label>
            <input v-model="form.last_name_kanji" class="form-control" />
          </div>
          <div class="col-md-3">
            <label class="form-label">氏名（名）</label>
            <input v-model="form.first_name_kanji" class="form-control" />
          </div>
          <div class="col-md-3">
            <label class="form-label">フリガナ（姓）</label>
            <input v-model="form.last_name_kana" class="form-control" />
          </div>
          <div class="col-md-3">
            <label class="form-label">フリガナ（名）</label>
            <input v-model="form.first_name_kana" class="form-control" />
          </div>
          <div class="col-md-4">
            <label class="form-label">所属校舎</label>
            <select v-model="form.branch_id" class="form-select">
              <option value="本部">本部</option>
              <option value="渋谷校">渋谷校</option>
              <option value="自由が丘校">自由が丘校</option>
              <option value="吉祥寺校">吉祥寺校</option>
              <option value="二子玉川校">二子玉川校</option>
              <option value="目黒校">目黒校</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">役職</label>
            <input v-model="form.job_title" class="form-control" placeholder="校舎長" />
          </div>
        </div>
      </div>

      <div v-if="errorMsg" class="alert alert-danger" style="font-size:13px;">{{ errorMsg }}</div>

      <div class="d-flex gap-2 justify-content-end">
        <button type="button" class="btn btn-secondary" @click="$router.back()">キャンセル</button>
        <button type="submit" class="btn btn-primary" :disabled="submitting">保存する</button>
      </div>
    </form>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { usersApi } from '@/api/users'
import { useToastStore } from '@/stores/toast'

const route = useRoute()
const router = useRouter()
const toast = useToastStore()
const loading = ref(true)
const submitting = ref(false)
const errorMsg = ref('')
const stateVersion = ref(1)

const form = ref({
  last_name_kanji: '',
  first_name_kanji: '',
  last_name_kana: '',
  first_name_kana: '',
  branch_id: '',
  job_title: '',
})

async function loadUser() {
  loading.value = true
  try {
    const res = await usersApi.get(Number(route.params.id))
    const u = res.data.data
    stateVersion.value = res.data.state_version
    Object.keys(form.value).forEach(key => {
      if (key in u) (form.value as any)[key] = u[key] ?? ''
    })
  } catch {
    toast.error('ユーザー情報の取得に失敗しました')
  } finally {
    loading.value = false
  }
}

async function submit() {
  errorMsg.value = ''
  submitting.value = true
  try {
    await usersApi.update(Number(route.params.id), { ...form.value, state_version: stateVersion.value })
    toast.success('ユーザー情報を更新しました')
    router.push(`/users/${route.params.id}`)
  } catch (err: any) {
    errorMsg.value = err.response?.data?.error?.message ?? '保存に失敗しました'
  } finally {
    submitting.value = false
  }
}

onMounted(loadUser)
</script>
