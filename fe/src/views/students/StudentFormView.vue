<template>
  <div>
    <div class="d-flex align-items-center gap-3 mb-4">
      <RouterLink to="/students" class="btn btn-secondary">← 戻る</RouterLink>
      <h1 class="page-title">{{ isEdit ? '在籍生徒 編集' : '新規生徒登録' }}</h1>
    </div>

    <div v-if="loadingData" class="loading-spinner"><div class="spinner"></div></div>

    <form v-else @submit.prevent="submit">
      <!-- 基本情報 -->
      <div class="crm-card mb-3">
        <div class="form-section-title">基本情報</div>
        <div class="row g-3">
          <div class="col-md-6" v-if="isEdit">
            <label class="form-label">生徒番号</label>
            <input :value="form.student_code" class="form-control" readonly />
          </div>
          <div class="col-md-6">
            <label class="form-label">氏名（姓）<span class="required">*</span></label>
            <input v-model="form.last_name" class="form-control" required placeholder="例：佐藤" />
          </div>
          <div class="col-md-6">
            <label class="form-label">氏名（名）<span class="required">*</span></label>
            <input v-model="form.first_name" class="form-control" required placeholder="例：凛" />
          </div>
          <div class="col-md-6">
            <label class="form-label">フリガナ（姓）<span class="required">*</span></label>
            <input v-model="form.last_name_kana" class="form-control" required placeholder="例：サトウ" />
          </div>
          <div class="col-md-6">
            <label class="form-label">フリガナ（名）<span class="required">*</span></label>
            <input v-model="form.first_name_kana" class="form-control" required placeholder="例：リン" />
          </div>
          <div class="col-md-6">
            <label class="form-label">氏名（ローマ字・姓）</label>
            <input v-model="form.last_name_roman" class="form-control" placeholder="例：Sato" />
          </div>
          <div class="col-md-6">
            <label class="form-label">氏名（ローマ字・名）</label>
            <input v-model="form.first_name_roman" class="form-control" placeholder="例：Rin" />
          </div>
          <div class="col-md-4">
            <label class="form-label">生年月日<span class="required">*</span></label>
            <input v-model="form.date_of_birth" type="date" class="form-control" required />
          </div>
          <div class="col-md-4">
            <label class="form-label">性別</label>
            <select v-model="form.gender" class="form-select">
              <option value="">選択してください</option>
              <option value="男性">男性</option>
              <option value="女性">女性</option>
              <option value="回答しない">回答しない</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">学年<span class="required">*</span></label>
            <select v-model="form.school_grade" class="form-select" required>
              <option value="">選択してください</option>
              <option v-for="g in grades" :key="g" :value="g">{{ g }}</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">在籍学校名</label>
            <input v-model="form.attending_school" class="form-control" placeholder="例：渋谷区立広尾中学校" />
          </div>
        </div>
      </div>

      <!-- 受講情報 -->
      <div class="crm-card mb-3">
        <div class="form-section-title">受講情報</div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">コース<span class="required">*</span></label>
            <select v-model="form.course" class="form-select" required>
              <option value="">選択してください</option>
              <option value="英語塾 J PREP">英語塾 J PREP</option>
              <option value="J PREP Kids">J PREP Kids</option>
              <option value="J PREP A+">J PREP A+</option>
              <option value="Sunnyside International Kindergarten">Sunnyside International Kindergarten</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">校舎<span class="required">*</span></label>
            <select v-model="form.school_branch" class="form-select" required>
              <option value="">選択してください</option>
              <option value="渋谷校">渋谷校</option>
              <option value="自由が丘校">自由が丘校</option>
              <option value="吉祥寺校">吉祥寺校</option>
              <option value="二子玉川校">二子玉川校</option>
              <option value="目黒校">目黒校</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">受講開始日</label>
            <input v-model="form.enrollment_start_date" type="date" class="form-control" />
          </div>
          <div class="col-md-6">
            <label class="form-label">現在のレベル</label>
            <select v-model="form.current_level" class="form-select">
              <option value="">選択してください</option>
              <option v-for="l in levels" :key="l" :value="l">{{ l }}</option>
            </select>
          </div>
        </div>
      </div>

      <!-- 月謝・請求 -->
      <div class="crm-card mb-3">
        <div class="form-section-title">月謝・請求</div>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">月謝（税込）<span class="required">*</span></label>
            <input v-model.number="form.monthly_fee" type="number" class="form-control" required min="0" placeholder="例：38500" />
          </div>
          <div class="col-md-4">
            <label class="form-label">請求サイクル</label>
            <select v-model="form.billing_cycle" class="form-select">
              <option value="">選択してください</option>
              <option value="毎月1日">毎月1日</option>
              <option value="毎月15日">毎月15日</option>
              <option value="毎月末日">毎月末日</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">割引・特典</label>
            <input v-model="form.discount_note" class="form-control" placeholder="例：兄弟割引 −2,200円/月" />
          </div>
        </div>
      </div>

      <!-- 保護者・連絡先 -->
      <div class="crm-card mb-3">
        <div class="form-section-title">保護者・連絡先</div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">保護者氏名<span class="required">*</span></label>
            <input v-model="form.guardian_name" class="form-control" required placeholder="例：佐藤 恵子" />
          </div>
          <div class="col-md-3">
            <label class="form-label">続柄</label>
            <select v-model="form.guardian_relation" class="form-select">
              <option value="">選択してください</option>
              <option value="父">父</option>
              <option value="母">母</option>
              <option value="祖父">祖父</option>
              <option value="祖母">祖母</option>
              <option value="その他">その他</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">連絡先電話番号（主）<span class="required">*</span></label>
            <input v-model="form.phone_primary" class="form-control" required placeholder="例：090-3245-7861" />
          </div>
          <div class="col-md-6">
            <label class="form-label">連絡先電話番号（副）</label>
            <input v-model="form.phone_secondary" class="form-control" placeholder="例：03-3461-2890" />
          </div>
          <div class="col-md-6">
            <label class="form-label">メールアドレス<span class="required">*</span></label>
            <input v-model="form.guardian_email" type="email" class="form-control" required placeholder="例：keiko.sato@gmail.com" />
          </div>
          <div class="col-md-3">
            <label class="form-label">LINE連絡</label>
            <select v-model="form.line_contact" class="form-select">
              <option value="">選択してください</option>
              <option value="登録済">登録済</option>
              <option value="未登録">未登録</option>
              <option value="不要">不要</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">都道府県</label>
            <select v-model="form.prefecture" class="form-select">
              <option value="">選択してください</option>
              <option value="東京都">東京都</option>
              <option value="神奈川県">神奈川県</option>
              <option value="千葉県">千葉県</option>
              <option value="埼玉県">埼玉県</option>
              <option value="その他">その他</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">市区町村・番地</label>
            <input v-model="form.address_line1" class="form-control" placeholder="例：渋谷区広尾3-12-8" />
          </div>
          <div class="col-md-6">
            <label class="form-label">建物名・部屋番号</label>
            <input v-model="form.address_line2" class="form-control" placeholder="例：広尾マンション502" />
          </div>
        </div>
      </div>

      <!-- 個人情報同意 -->
      <div class="crm-card mb-3">
        <div class="form-section-title">個人情報・同意管理</div>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">個人情報同意状況</label>
            <select v-model="form.privacy_consent_status" class="form-select">
              <option value="">選択してください</option>
              <option value="同意済">同意済</option>
              <option value="未確認">未確認</option>
              <option value="同意不要（移行データ）">同意不要（移行データ）</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">個人情報同意日</label>
            <input v-model="form.privacy_consent_date" type="date" class="form-control" />
          </div>
        </div>
      </div>

      <!-- 備考 -->
      <div class="crm-card mb-3">
        <div class="form-section-title">備考</div>
        <div class="row g-3">
          <div class="col-12">
            <label class="form-label">備考</label>
            <textarea v-model="form.remarks" class="form-control" rows="3" maxlength="2000"></textarea>
          </div>
        </div>
      </div>

      <!-- 編集理由（編集時のみ） -->
      <div v-if="isEdit" class="crm-card mb-3">
        <div class="form-section-title">更新時の確認</div>
        <div class="row g-3">
          <div class="col-12">
            <label class="form-label">編集理由<span class="required">*</span></label>
            <textarea v-model="form.edit_reason" class="form-control" rows="2" required maxlength="500" placeholder="例：保護者より電話番号の変更依頼を受けたため更新。"></textarea>
            <div class="form-hint">監査ログに記録されます。</div>
          </div>
        </div>
      </div>

      <div v-if="errors.length" class="alert alert-danger mb-3" style="font-size:13px;">
        <div v-for="e in errors" :key="e">{{ e }}</div>
      </div>

      <div class="d-flex justify-content-end gap-2">
        <RouterLink to="/students" class="btn btn-secondary">キャンセル</RouterLink>
        <button type="submit" class="btn btn-primary" :disabled="submitting">
          {{ submitting ? '保存中...' : '保存する' }}
        </button>
      </div>
    </form>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { studentsApi } from '@/api/students'
import { useToastStore } from '@/stores/toast'

const route = useRoute()
const router = useRouter()
const toast = useToastStore()

const isEdit = computed(() => !!route.params.id && route.path.includes('/edit'))
const loadingData = ref(false)
const submitting = ref(false)
const errors = ref<string[]>([])

const grades = ['年少（3歳）', '年中（4歳）', '年長（5歳）', '年長（6歳）', '小学1年生', '小学2年生', '小学3年生', '小学4年生', '小学5年生', '小学6年生', '中学1年生', '中学2年生', '中学3年生', '高校1年生', '高校2年生', '高校3年生']
const levels = ['Level 1（CEFR A1相当）', 'Level 2（CEFR A2相当）', 'Level 3（CEFR B1相当）', 'Level 4（CEFR B1+相当）', 'Level 5（CEFR B2相当）', 'Level 6（CEFR C1相当）']

const form = reactive({
  student_code: '', last_name: '', first_name: '',
  last_name_kana: '', first_name_kana: '',
  last_name_roman: '', first_name_roman: '',
  date_of_birth: '', gender: '', school_grade: '',
  attending_school: '', course: '', school_branch: '',
  enrollment_start_date: '', current_level: '',
  monthly_fee: 0, billing_cycle: '', discount_note: '',
  guardian_name: '', guardian_relation: '',
  phone_primary: '', phone_secondary: '',
  guardian_email: '', line_contact: '',
  prefecture: '', address_line1: '', address_line2: '',
  privacy_consent_status: '', privacy_consent_date: '',
  remarks: '', edit_reason: '', state_version: 1,
})

async function load() {
  if (!isEdit.value) return
  loadingData.value = true
  try {
    const res = await studentsApi.get(Number(route.params.id))
    const d = res.data.data
    Object.assign(form, {
      student_code: d.student_code,
      last_name: d.last_name, first_name: d.first_name,
      last_name_kana: d.last_name_kana, first_name_kana: d.first_name_kana,
      last_name_roman: d.last_name_roman ?? '',
      first_name_roman: d.first_name_roman ?? '',
      date_of_birth: d.date_of_birth ?? '',
      gender: d.gender ?? '', school_grade: d.school_grade,
      attending_school: d.attending_school ?? '',
      course: d.course ?? '', school_branch: d.school_branch ?? '',
      enrollment_start_date: d.enrollment_start_date ?? '',
      current_level: d.current_level ?? '',
      monthly_fee: d.monthly_fee ?? 0,
      billing_cycle: d.billing_cycle ?? '',
      discount_note: d.discount_note ?? '',
      guardian_name: d.guardian_name ?? '',
      guardian_relation: d.guardian_relation ?? '',
      phone_primary: d.phone_primary ?? '',
      phone_secondary: d.phone_secondary ?? '',
      guardian_email: d.guardian_email ?? '',
      line_contact: d.line_contact ?? '',
      prefecture: d.prefecture ?? '',
      address_line1: d.address_line1 ?? '',
      address_line2: d.address_line2 ?? '',
      privacy_consent_status: d.privacy_consent_status ?? '',
      privacy_consent_date: d.privacy_consent_date ?? '',
      remarks: d.remarks ?? '',
      state_version: d.state_version,
    })
  } finally { loadingData.value = false }
}

async function submit() {
  errors.value = []
  submitting.value = true
  try {
    if (isEdit.value) {
      await studentsApi.update(Number(route.params.id), { ...form })
      toast.success('生徒情報を更新しました')
      router.push(`/students/${route.params.id}`)
    } else {
      const res = await studentsApi.create({ ...form })
      toast.success('生徒を登録しました')
      router.push(`/students/${res.data.data.id}`)
    }
  } catch (e: unknown) {
    const err = e as { response?: { data?: { error?: { details?: Record<string, string[]> } } } }
    errors.value = Object.values(err.response?.data?.error?.details ?? {}).flat()
    if (!errors.value.length) errors.value = ['保存に失敗しました']
  } finally { submitting.value = false }
}

onMounted(load)
</script>
