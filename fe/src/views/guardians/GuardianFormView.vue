<template>
  <div>
    <div class="d-flex align-items-center gap-3 mb-3">
      <button class="btn btn-secondary btn-sm" @click="$router.back()">← 戻る</button>
      <h1 class="page-title">{{ isEdit ? '保護者情報 編集' : '保護者情報 新規登録' }}</h1>
    </div>

    <form @submit.prevent="submit">
      <div class="crm-card mb-3">
        <div class="form-section-title">基本情報</div>
        <div class="row g-3">
          <div class="col-md-3">
            <label class="form-label">氏名（姓）<span class="required">*</span></label>
            <input v-model="form.last_name" class="form-control" placeholder="石川" required />
          </div>
          <div class="col-md-3">
            <label class="form-label">氏名（名）<span class="required">*</span></label>
            <input v-model="form.first_name" class="form-control" placeholder="恵美" required />
          </div>
          <div class="col-md-3">
            <label class="form-label">フリガナ（姓）<span class="required">*</span></label>
            <input v-model="form.last_name_kana" class="form-control" placeholder="イシカワ" required />
          </div>
          <div class="col-md-3">
            <label class="form-label">フリガナ（名）<span class="required">*</span></label>
            <input v-model="form.first_name_kana" class="form-control" placeholder="エミ" required />
          </div>
          <div class="col-md-3">
            <label class="form-label">続柄<span class="required">*</span></label>
            <select v-model="form.relationship" class="form-select" required>
              <option value="">選択してください</option>
              <option value="母">母</option>
              <option value="父">父</option>
              <option value="祖母">祖母</option>
              <option value="祖父">祖父</option>
              <option value="兄・姉">兄・姉</option>
              <option value="その他">その他</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">担当校舎<span class="required">*</span></label>
            <select v-model="form.school" class="form-select" required>
              <option value="">選択してください</option>
              <option value="渋谷校">渋谷校</option>
              <option value="自由が丘校">自由が丘校</option>
              <option value="吉祥寺校">吉祥寺校</option>
              <option value="二子玉川校">二子玉川校</option>
              <option value="目黒校">目黒校</option>
            </select>
          </div>
        </div>
      </div>

      <div class="crm-card mb-3">
        <div class="form-section-title">連絡先</div>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">電話番号（主）<span class="required">*</span></label>
            <input v-model="form.phone_primary" class="form-control" placeholder="090-3421-8876" required />
          </div>
          <div class="col-md-4">
            <label class="form-label">電話番号（副）</label>
            <input v-model="form.phone_secondary" class="form-control" placeholder="03-1234-5678" />
          </div>
          <div class="col-md-4">
            <label class="form-label">メールアドレス（主）<span class="required">*</span></label>
            <input v-model="form.email_primary" type="email" class="form-control" placeholder="emi@example.com" required />
          </div>
          <div class="col-md-4">
            <label class="form-label">メールアドレス（副）</label>
            <input v-model="form.email_secondary" type="email" class="form-control" />
          </div>
          <div class="col-md-4">
            <label class="form-label">連絡方法の希望</label>
            <select v-model="form.contact_preference" class="form-select">
              <option value="">選択してください</option>
              <option value="メール優先">メール優先</option>
              <option value="電話優先">電話優先</option>
              <option value="LINEを希望">LINEを希望</option>
              <option value="どちらでも可">どちらでも可</option>
            </select>
          </div>
        </div>
      </div>

      <div class="crm-card mb-3">
        <div class="form-section-title">住所</div>
        <div class="row g-3">
          <div class="col-md-3">
            <label class="form-label">郵便番号</label>
            <input v-model="form.postal_code" class="form-control" placeholder="150-0001" />
          </div>
          <div class="col-md-3">
            <label class="form-label">都道府県</label>
            <select v-model="form.prefecture" class="form-select">
              <option value="">選択</option>
              <option value="東京都">東京都</option>
              <option value="神奈川県">神奈川県</option>
              <option value="千葉県">千葉県</option>
              <option value="埼玉県">埼玉県</option>
              <option value="その他">その他</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">住所</label>
            <input v-model="form.address_line1" class="form-control" placeholder="渋谷区道玄坂1-1-1" />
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
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { guardiansApi } from '@/api/guardians'
import { useToastStore } from '@/stores/toast'

const route = useRoute()
const router = useRouter()
const toast = useToastStore()

const isEdit = computed(() => !!route.params.id && route.params.id !== 'new')
const submitting = ref(false)
const errorMsg = ref('')
const stateVersion = ref(1)

const form = ref({
  last_name: '',
  first_name: '',
  last_name_kana: '',
  first_name_kana: '',
  relationship: '',
  school: '',
  phone_primary: '',
  phone_secondary: '',
  email_primary: '',
  email_secondary: '',
  contact_preference: '',
  postal_code: '',
  prefecture: '',
  address_line1: '',
})

async function loadGuardian() {
  if (!isEdit.value) return
  try {
    const res = await guardiansApi.get(Number(route.params.id))
    const g = res.data.data
    stateVersion.value = res.data.state_version
    Object.keys(form.value).forEach(key => {
      if (key in g) (form.value as any)[key] = g[key] ?? ''
    })
  } catch {
    toast.error('保護者情報の取得に失敗しました')
  }
}

async function submit() {
  errorMsg.value = ''
  submitting.value = true
  try {
    const payload: Record<string, unknown> = { ...form.value }
    if (isEdit.value) {
      payload.state_version = stateVersion.value
      await guardiansApi.update(Number(route.params.id), payload)
      toast.success('保護者情報を更新しました')
      router.push(`/guardians/${route.params.id}`)
    } else {
      const res = await guardiansApi.create(payload)
      toast.success('保護者を登録しました')
      router.push(`/guardians/${res.data.data.id}`)
    }
  } catch (err: any) {
    errorMsg.value = err.response?.data?.error?.message ?? '保存に失敗しました'
  } finally {
    submitting.value = false
  }
}

onMounted(loadGuardian)
</script>
