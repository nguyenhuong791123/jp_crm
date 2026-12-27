<template>
  <div>
    <div class="d-flex align-items-center gap-3 mb-3">
      <button class="btn btn-secondary btn-sm" @click="$router.back()">← 戻る</button>
      <h1 class="page-title">{{ isEdit ? '生徒情報 編集' : '新規生徒登録' }}</h1>
    </div>

    <form @submit.prevent="submit">
      <!-- 基本情報 -->
      <div class="crm-card mb-3">
        <div class="form-section-title">基本情報</div>
        <div class="row g-3">
          <div class="col-md-3">
            <label class="form-label">氏名（姓）<span class="required">*</span></label>
            <input v-model="form.last_name" class="form-control" placeholder="佐藤" required />
          </div>
          <div class="col-md-3">
            <label class="form-label">氏名（名）<span class="required">*</span></label>
            <input v-model="form.first_name" class="form-control" placeholder="凛" required />
          </div>
          <div class="col-md-3">
            <label class="form-label">フリガナ（姓）<span class="required">*</span></label>
            <input v-model="form.last_name_kana" class="form-control" placeholder="サトウ" required />
          </div>
          <div class="col-md-3">
            <label class="form-label">フリガナ（名）<span class="required">*</span></label>
            <input v-model="form.first_name_kana" class="form-control" placeholder="リン" required />
          </div>
          <div class="col-md-3">
            <label class="form-label">生年月日<span class="required">*</span></label>
            <input v-model="form.date_of_birth" type="date" class="form-control" required />
          </div>
          <div class="col-md-3">
            <label class="form-label">性別</label>
            <select v-model="form.gender" class="form-select">
              <option value="">選択してください</option>
              <option value="男性">男性</option>
              <option value="女性">女性</option>
              <option value="回答しない">回答しない</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">学年<span class="required">*</span></label>
            <select v-model="form.school_grade" class="form-select" required>
              <option value="">選択してください</option>
              <option value="年少（3歳）">年少（3歳）</option>
              <option value="年中（4歳）">年中（4歳）</option>
              <option value="年長（5歳）">年長（5歳）</option>
              <option value="小学1年生">小学1年生</option>
              <option value="小学2年生">小学2年生</option>
              <option value="小学3年生">小学3年生</option>
              <option value="小学4年生">小学4年生</option>
              <option value="小学5年生">小学5年生</option>
              <option value="小学6年生">小学6年生</option>
              <option value="中学1年生">中学1年生</option>
              <option value="中学2年生">中学2年生</option>
              <option value="中学3年生">中学3年生</option>
              <option value="高校1年生">高校1年生</option>
              <option value="高校2年生">高校2年生</option>
              <option value="高校3年生">高校3年生</option>
            </select>
          </div>
        </div>
      </div>

      <!-- 受講情報 -->
      <div class="crm-card mb-3">
        <div class="form-section-title">受講情報</div>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">コース<span class="required">*</span></label>
            <select v-model="form.course" class="form-select" required>
              <option value="">選択してください</option>
              <option value="英語塾 J PREP">英語塾 J PREP</option>
              <option value="J PREP Kids">J PREP Kids</option>
              <option value="J PREP A+">J PREP A+</option>
              <option value="Sunnyside International Kindergarten">Sunnyside International Kindergarten</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">担当校舎<span class="required">*</span></label>
            <select v-model="form.school_branch" class="form-select" required>
              <option value="">選択してください</option>
              <option value="渋谷校">渋谷校</option>
              <option value="自由が丘校">自由が丘校</option>
              <option value="吉祥寺校">吉祥寺校</option>
              <option value="二子玉川校">二子玉川校</option>
              <option value="目黒校">目黒校</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">月謝（円）<span class="required">*</span></label>
            <input v-model.number="form.monthly_fee" type="number" class="form-control" placeholder="38500" required min="0" />
          </div>
          <div class="col-md-4">
            <label class="form-label">入学日</label>
            <input v-model="form.enrollment_start_date" type="date" class="form-control" />
          </div>
          <div class="col-md-4">
            <label class="form-label">現在のレベル</label>
            <select v-model="form.current_level" class="form-select">
              <option value="">選択してください</option>
              <option value="Level 1（CEFR A1相当）">Level 1（CEFR A1相当）</option>
              <option value="Level 2（CEFR A2相当）">Level 2（CEFR A2相当）</option>
              <option value="Level 3（CEFR B1相当）">Level 3（CEFR B1相当）</option>
              <option value="Level 4（CEFR B1+相当）">Level 4（CEFR B1+相当）</option>
              <option value="Level 5（CEFR B2相当）">Level 5（CEFR B2相当）</option>
              <option value="Level 6（CEFR C1相当）">Level 6（CEFR C1相当）</option>
            </select>
          </div>
        </div>
      </div>

      <!-- 保護者情報 -->
      <div class="crm-card mb-3">
        <div class="form-section-title">保護者情報</div>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">保護者名<span class="required">*</span></label>
            <input v-model="form.guardian_name" class="form-control" placeholder="佐藤 恵子" required />
          </div>
          <div class="col-md-2">
            <label class="form-label">続柄</label>
            <select v-model="form.guardian_relation" class="form-select">
              <option value="">選択</option>
              <option value="母">母</option>
              <option value="父">父</option>
              <option value="祖母">祖母</option>
              <option value="祖父">祖父</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">電話番号<span class="required">*</span></label>
            <input v-model="form.phone_primary" class="form-control" placeholder="090-3245-6789" required />
          </div>
          <div class="col-md-3">
            <label class="form-label">メールアドレス<span class="required">*</span></label>
            <input v-model="form.guardian_email" type="email" class="form-control" placeholder="keiko@example.com" required />
          </div>
        </div>
      </div>

      <!-- 編集理由（編集時のみ） -->
      <div v-if="isEdit" class="crm-card mb-3">
        <div class="form-section-title">編集理由</div>
        <div>
          <label class="form-label">編集理由<span class="required">*</span></label>
          <textarea v-model="form.edit_reason" class="form-control" rows="2" placeholder="変更内容の理由を記入してください" required></textarea>
        </div>
      </div>

      <!-- エラー表示 -->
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
import { studentsApi } from '@/api/students'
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
  date_of_birth: '',
  gender: '',
  school_grade: '',
  course: '',
  school_branch: '',
  monthly_fee: 0,
  enrollment_start_date: '',
  current_level: '',
  guardian_name: '',
  guardian_relation: '',
  phone_primary: '',
  guardian_email: '',
  edit_reason: '',
})

async function loadStudent() {
  if (!isEdit.value) return
  try {
    const res = await studentsApi.get(Number(route.params.id))
    const s = res.data.data
    stateVersion.value = res.data.state_version
    Object.keys(form.value).forEach(key => {
      if (key in s) (form.value as any)[key] = s[key] ?? ''
    })
  } catch {
    toast.error('生徒情報の取得に失敗しました')
  }
}

async function submit() {
  errorMsg.value = ''
  submitting.value = true
  try {
    const payload: Record<string, unknown> = { ...form.value }
    if (isEdit.value) {
      payload.state_version = stateVersion.value
      await studentsApi.update(Number(route.params.id), payload)
      toast.success('生徒情報を更新しました')
      router.push(`/students/${route.params.id}`)
    } else {
      const res = await studentsApi.create(payload)
      toast.success('生徒を登録しました')
      router.push(`/students/${res.data.data.id}`)
    }
  } catch (err: any) {
    errorMsg.value = err.response?.data?.error?.message ?? '保存に失敗しました'
  } finally {
    submitting.value = false
  }
}

onMounted(loadStudent)
</script>
