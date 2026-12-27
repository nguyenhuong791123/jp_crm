<template>
  <div>
    <div class="d-flex align-items-center gap-3 mb-4">
      <RouterLink to="/guardians" class="btn btn-secondary">← 戻る</RouterLink>
      <h1 class="page-title">{{ isEdit ? '保護者情報 編集' : '保護者情報 新規登録' }}</h1>
    </div>

    <div v-if="loadingData" class="loading-spinner"><div class="spinner"></div></div>

    <form v-else @submit.prevent="submit">
      <!-- 基本情報 -->
      <div class="crm-card mb-3">
        <div class="form-section-title">基本情報</div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">氏名（姓）<span class="required">*</span></label>
            <input v-model="form.last_name" class="form-control" required placeholder="例：石川" />
          </div>
          <div class="col-md-6">
            <label class="form-label">氏名（名）<span class="required">*</span></label>
            <input v-model="form.first_name" class="form-control" required placeholder="例：恵美" />
          </div>
          <div class="col-md-6">
            <label class="form-label">フリガナ（姓）<span class="required">*</span></label>
            <input v-model="form.last_name_kana" class="form-control" required placeholder="例：イシカワ" />
          </div>
          <div class="col-md-6">
            <label class="form-label">フリガナ（名）<span class="required">*</span></label>
            <input v-model="form.first_name_kana" class="form-control" required placeholder="例：エミ" />
          </div>
          <div class="col-md-4">
            <label class="form-label">続柄<span class="required">*</span></label>
            <select v-model="form.relationship" class="form-select" required>
              <option value="">選択してください</option>
              <option value="母">母</option><option value="父">父</option>
              <option value="祖母">祖母</option><option value="祖父">祖父</option>
              <option value="兄・姉">兄・姉</option><option value="叔母・叔父">叔母・叔父</option>
              <option value="その他">その他</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">国籍・使用言語</label>
            <select v-model="form.language" class="form-select">
              <option value="">選択してください</option>
              <option value="日本語">日本語</option><option value="英語">英語</option>
              <option value="日英バイリンガル">日英バイリンガル</option>
              <option value="中国語">中国語</option><option value="韓国語">韓国語</option>
              <option value="その他">その他</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">担当校舎<span class="required">*</span></label>
            <select v-model="form.school" class="form-select" required>
              <option value="">選択してください</option>
              <option value="渋谷校">渋谷校</option><option value="自由が丘校">自由が丘校</option>
              <option value="吉祥寺校">吉祥寺校</option><option value="二子玉川校">二子玉川校</option>
              <option value="目黒校">目黒校</option>
            </select>
          </div>
        </div>
      </div>

      <!-- 連絡先情報 -->
      <div class="crm-card mb-3">
        <div class="form-section-title">連絡先情報</div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">電話番号（主）<span class="required">*</span></label>
            <input v-model="form.phone_primary" class="form-control" required placeholder="例：090-3421-8876" />
          </div>
          <div class="col-md-6">
            <label class="form-label">電話番号（副）</label>
            <input v-model="form.phone_secondary" class="form-control" placeholder="例：03-6418-2200" />
          </div>
          <div class="col-md-6">
            <label class="form-label">メールアドレス（主）<span class="required">*</span></label>
            <input v-model="form.email_primary" type="email" class="form-control" required placeholder="例：emi.ishikawa@gmail.com" />
          </div>
          <div class="col-md-6">
            <label class="form-label">メールアドレス（副）</label>
            <input v-model="form.email_secondary" type="email" class="form-control" placeholder="例：e.ishikawa@example.co.jp" />
          </div>
          <div class="col-md-3">
            <label class="form-label">都道府県</label>
            <select v-model="form.prefecture" class="form-select">
              <option value="">選択してください</option>
              <option value="東京都">東京都</option><option value="神奈川県">神奈川県</option>
              <option value="埼玉県">埼玉県</option><option value="千葉県">千葉県</option>
              <option value="その他">その他</option>
            </select>
          </div>
          <div class="col-md-5">
            <label class="form-label">市区町村・番地</label>
            <input v-model="form.address_line1" class="form-control" placeholder="例：渋谷区道玄坂1-14-6" />
          </div>
          <div class="col-md-4">
            <label class="form-label">建物名・部屋番号</label>
            <input v-model="form.address_line2" class="form-control" placeholder="例：渋谷パークビル302" />
          </div>
          <div class="col-md-4">
            <label class="form-label">連絡可能時間帯</label>
            <input v-model="form.contact_hours" class="form-control" placeholder="例：平日 10:00〜18:00" />
          </div>
          <div class="col-md-4">
            <label class="form-label">連絡方法の希望</label>
            <select v-model="form.contact_preference" class="form-select">
              <option value="">選択してください</option>
              <option value="メール優先">メール優先</option><option value="電話優先">電話優先</option>
              <option value="LINEを希望">LINEを希望</option><option value="どちらでも可">どちらでも可</option>
            </select>
          </div>
          <div class="col-md-4 d-flex align-items-end">
            <div class="form-check form-switch">
              <input v-model="form.line_linked" class="form-check-input" type="checkbox" id="lineLinked" />
              <label class="form-check-label" for="lineLinked">LINE連携済</label>
            </div>
          </div>
        </div>
      </div>

      <!-- 備考 -->
      <div class="crm-card mb-3">
        <div class="form-section-title">備考・その他</div>
        <div class="row g-3">
          <div class="col-12">
            <label class="form-label">備考・特記事項</label>
            <textarea v-model="form.notes" class="form-control" rows="3" maxlength="2000"></textarea>
          </div>
          <div class="col-12">
            <label class="form-label">内部メモ（スタッフのみ閲覧）</label>
            <textarea v-model="form.internal_memo" class="form-control" rows="2" maxlength="2000"></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label">旧システムID（SuiteCRM）</label>
            <input v-model="form.legacy_id_suitecrm" class="form-control" placeholder="例：SugarCRM-Contact-00128" />
          </div>
          <div class="col-md-6">
            <label class="form-label">旧システムID（生徒管理v2）</label>
            <input v-model="form.legacy_id_v2" class="form-control" placeholder="例：v2-Parent-00441" />
          </div>
        </div>FILE: fe/src/views/guardians/GuardianFormView.vue
```vue
<template>
  <div class="guardian-form-view">
    <div class="page-header mb-4">
      <div class="d-flex align-items-center gap-3">
        <button class="btn btn-outline-secondary btn-sm" @click="$router.back()">
          <i class="bi bi-arrow-left"></i>
        </button>
        <div>
          <h1 class="page-title">{{ isEdit ? '保護者情報編集' : '保護者登録' }}</h1>
          <p class="page-subtitle text-muted mb-0">{{ isEdit ? '保護者の情報を編集します' : '新しい保護者を登録します' }}</p>
        </div>
      </div>
    </div>

    <form @submit.prevent="submit">
      <!-- 基本情報 -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title mb-0"><i class="bi bi-person me-2"></i>基本情報</h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label required">姓（漢字）</label>
              <input v-model="form.last_name" class="form-control" :class="{'is-invalid': errors.last_name}" required placeholder="例：山田" />
              <div class="invalid-feedback">{{ errors.last_name }}</div>
            </div>
            <div class="col-md-6">
              <label class="form-label required">名（漢字）</label>
              <input v-model="form.first_name" class="form-control" :class="{'is-invalid': errors.first_name}" required placeholder="例：花子" />
              <div class="invalid-feedback">{{ errors.first_name }}</div>
            </div>
            <div class="col-md-6">
              <label class="form-label">姓（フリガナ）</label>
              <input v-model="form.last_name_kana" class="form-control" placeholder="例：ヤマダ" />
            </div>
            <div class="col-md-6">
              <label class="form-label">名（フリガナ）</label>
              <input v-model="form.first_name_kana" class="form-control" placeholder="例：ハナコ" />
            </div>
            <div class="col-md-6">
              <label class="form-label">続柄</label>
              <select v-model="form.relationship" class="form-select">
                <option value="">選択してください</option>
                <option value="father">父</option>
                <option value="mother">母</option>
                <option value="grandfather">祖父</option>
                <option value="grandmother">祖母</option>
                <option value="guardian">後見人</option>
                <option value="other">その他</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">職業</label>
              <input v-model="form.occupation" class="form-control" placeholder="例：会社員" />
            </div>
          </div>
        </div>
      </div>

      <!-- 連絡先情報 -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title mb-0"><i class="bi bi-telephone me-2"></i>連絡先情報</h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label required">メールアドレス（主）</label>
              <input v-model="form.email_primary" type="email" class="form-control" :class="{'is-invalid': errors.email_primary}" required placeholder="例：hanako@example.com" />
              <div class="invalid-feedback">{{ errors.email_primary }}</div>
            </div>
            <div class="col-md-6">
              <label class="form-label">メールアドレス（副）</label>
              <input v-model="form.email_secondary" type="email" class="form-control" placeholder="例：hanako2@example.com" />
            </div>
            <div class="col-md-6">
              <label class="form-label">電話番号（主）</label>
              <input v-model="form.phone_primary" class="form-control" placeholder="例：090-1234-5678" />
            </div>
            <div class="col-md-6">
              <label class="form-label">電話番号（副）</label>
              <input v-model="form.phone_secondary" class="form-control" placeholder="例：03-1234-5678" />
            </div>
            <div class="col-12">
              <label class="form-label">住所</label>
              <input v-model="form.address" class="form-control" placeholder="例：東京都渋谷区..." />
            </div>
            <div class="col-md-4">
              <label class="form-label">LINE ID</label>
              <input v-model="form.line_id" class="form-control" placeholder="LINE ID" />
            </div>
            <div class="col-md-4">
              <label class="form-label">希望連絡方法</label>
              <select v-model="form.preferred_contact_method" class="form-select">
                <option value="">選択してください</option>
                <option value="email">メール</option>
                <option value="phone">電話</option>
                <option value="line">LINE</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">希望連絡時間帯</label>
              <input v-model="form.preferred_contact_time" class="form-control" placeholder="例：平日18時以降" />
            </div>
          </div>
        </div>
      </div>

      <!-- 備考・その他 -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title mb-0"><i class="bi bi-card-text me-2"></i>備考・その他</h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">備考</label>
              <textarea v-model="form.notes" class="form-control" rows="3" placeholder="特記事項があれば入力してください"></textarea>
            </div>
            <div class="col-12">
              <label class="form-label">内部メモ</label>
              <textarea v-model="form.internal_memo" class="form-control" rows="3" placeholder="スタッフ間の共有メモ（保護者には非表示）"></textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label">旧システムID（SuiteCRM）</label>
              <input v-model="form.legacy_id_suitecrm" class="form-control" placeholder="例：suite-Parent-00441" />
            </div>
            <div class="col-md-6">
              <label class="form-label">旧システムID（生徒管理v2）</label>
              <input v-model="form.legacy_id_v2" class="form-control" placeholder="例：v2-Parent-00441" />
            </div>
          </div>
        </div>
      </div>

      <!-- 個人情報同意 -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title mb-0"><i class="bi bi-shield-check me-2"></i>個人情報同意</h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">同意ステータス</label>
              <select v-model="form.consent_status" class="form-select">
                <option value="pending">未確認</option>
                <option value="obtained">同意済み</option>
                <option value="revoked">撤回済み</option>
                <option value="expired">期限切れ</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">同意取得日</label>
              <input v-model="form.consent_obtained_at" type="date" class="form-control" />
            </div>
            <div class="col-md-6">
              <label class="form-label">同意バージョン</label>
              <input v-model="form.consent_version" class="form-control" placeholder="例：v2.1" />
            </div>
            <div class="col-md-6">
              <label class="form-label">次回確認予定日</label>
              <input v-model="form.consent_next_review_date" type="date" class="form-control" />
            </div>
            <div class="col-12">
              <label class="form-label">同意備考</label>
              <textarea v-model="form.consent_notes" class="form-control" rows="2" placeholder="同意に関する特記事項"></textarea>
            </div>
          </div>
        </div>
      </div>

      <!-- 編集理由（編集時のみ） -->
      <div v-if="isEdit" class="card mb-4">
        <div class="card-header">
          <h5 class="card-title mb-0"><i class="bi bi-pencil-square me-2"></i>編集理由</h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label required">編集理由</label>
              <textarea v-model="form.edit_reason" class="form-control" :class="{'is-invalid': errors.edit_reason}" rows="3" placeholder="編集理由を入力してください（必須）" required></textarea>
              <div class="invalid-feedback">{{ errors.edit_reason }}</div>
            </div>
          </div>
        </div>
      </div>

      <!-- エラー表示 -->
      <div v-if="submitError" class="alert alert-danger mb-4">
        <i class="bi bi-exclamation-triangle me-2"></i>{{ submitError }}
      </div>

      <!-- 送信ボタン -->
      <div class="d-flex justify-content-end gap-3 mb-4">
        <button type="button" class="btn btn-outline-secondary" @click="$router.back()">キャンセル</button>
        <button type="submit" class="btn btn-primary" :disabled="submitting">
          <span v-if="submitting" class="spinner-border spinner-border-sm me-2"></span>
          {{ isEdit ? '更新する' : '登録する' }}
        </button>
      </div>
    </form>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { guardiansApi } from '@/api/guardians'

const route = useRoute()
const router = useRouter()

const isEdit = computed(() => !!route.params.id)
const submitting = ref(false)
const submitError = ref('')
const errors = reactive<Record<string, string>>({})

const form = reactive({
  last_name: '',
  first_name: '',
  last_name_kana: '',
  first_name_kana: '',
  relationship: '',
  occupation: '',
  email_primary: '',
  email_secondary: '',
  phone_primary: '',
  phone_secondary: '',
  address: '',
  line_id: '',
  preferred_contact_method: '',
  preferred_contact_time: '',
  notes: '',
  internal_memo: '',
  legacy_id_suitecrm: '',
  legacy_id_v2: '',
  consent_status: 'pending',
  consent_obtained_at: '',
  consent_version: '',
  consent_next_review_date: '',
  consent_notes: '',
  edit_reason: '',
  state_version: 0,
})

async function load() {
  if (!isEdit.value) return
  try {
    const res = await guardiansApi.get(Number(route.params.id))
    const g = res.data.data
    Object.assign(form, {
      last_name: g.last_name ?? '',
      first_name: g.first_name ?? '',
      last_name_kana: g.last_name_kana ?? '',
      first_name_kana: g.first_name_kana ?? '',
      relationship: g.relationship ?? '',
      occupation: g.occupation ?? '',
      email_primary: g.email_primary ?? '',
      email_secondary: g.email_secondary ?? '',
      phone_primary: g.phone_primary ?? '',
      phone_secondary: g.phone_secondary ?? '',
      address: g.address ?? '',
      line_id: g.line_id ?? '',
      preferred_contact_method: g.preferred_contact_method ?? '',
      preferred_contact_time: g.preferred_contact_time ?? '',
      notes: g.notes ?? '',
      internal_memo: g.internal_memo ?? '',
      legacy_id_suitecrm: g.legacy_id_suitecrm ?? '',
      legacy_id_v2: g.legacy_id_v2 ?? '',
      consent_status: g.consent_status ?? 'pending',
      consent_obtained_at: g.consent_obtained_at ? g.consent_obtained_at.substring(0, 10) : '',
      consent_version: g.consent_version ?? '',
      consent_next_review_date: g.consent_next_review_date ? g.consent_next_review_date.substring(0, 10) : '',
      consent_notes: g.consent_notes ?? '',
      state_version: g.state_version ?? 0,
    })
  } catch (e) {
    submitError.value = 'データの読み込みに失敗しました'
  }
}

async function submit() {
  submitting.value = true
  submitError.value = ''
  Object.keys(errors).forEach(k => delete errors[k])

  try {
    if (isEdit.value) {
      await guardiansApi.update(Number(route.params.id), form)
      router.push(`/guardians/${route.params.id}`)
    } else {
      const res = await guardiansApi.create(form)
      router.push(`/guardians/${res.data.data.id}`)
    }
  } catch (e: any) {
    if (e.response?.status === 422) {
      const errs = e.response.data?.errors ?? {}
      Object.assign(errors, errs)
      submitError.value = '入力内容を確認してください'
    } else if (e.response?.status === 409) {
      submitError.value = '他のユーザーが同時に編集しました。ページを再読み込みして再試行してください。'
    } else {
      submitError.value = e.response?.data?.message ?? '保存に失敗しました'
    }
  } finally {
    submitting.value = false
  }
}

onMounted(load)
</script>

<style scoped lang="scss">
.required::after {
  content: ' *';
  color: var(--bs-danger);
}
</style>
```
