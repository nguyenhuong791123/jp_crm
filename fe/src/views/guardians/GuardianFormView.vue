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
        </div>
      </div>

      <!-- 個人情報同意 -->
      <div class="crm-card mb-3">
        <div class="form-section-title">個人情報同意管理</div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">同意ステータス</label>
            <select v-model="form.consent_status" class="form-select">
              <option value="registered">登録済（同意未取得）</option>
              <option value="consented">同意済</option>
              <option value="consent_revoked">同意撤回</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">同意取得方法</label>
            <select v-model="form.consent_method" class="form-select">
              <option value="">選択してください</option>
              <option value="書面（入会時同意書）">書面（入会時同意書）</option>
              <option value="システム上（電子同意）">システム上（電子同意）</option>
              <option value="メール返信による同意">メール返信による同意</option>
              <option value="口頭（要追加書面）">口頭（要追加書面）</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">同意取得日</label>
            <input v-model="form.consent_date" type="date" class="form-control" />
          </div>
        </div>
      </div>

      <!-- 編集理由（編集時のみ） -->
      <div v-if="isEdit" class="crm-card mb-3">
        <div class="form-section-title">更新時の確認</div>
        <div class="row g-3">
          <div class="col-12">
            <label class="form-label">編集理由<span class="required">*</span></label>
            <textarea v-model="form.edit_reason" class="form-control" rows="2" required maxlength="500" placeholder="例：保護者より連絡先変更依頼を受けたため更新。"></textarea>
            <div class="form-hint">監査ログに記録されます。</div>
          </div>
        </div>
      </div>

      <div v-if="errors.length" class="alert alert-danger mb-3" style="font-size:13px;">
        <div v-for="e in errors" :key="e">{{ e }}</div>
      </div>

      <div class="d-flex justify-content-end gap-2">
        <RouterLink to="/guardians" class="btn btn-secondary">キャンセル</RouterLink>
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
import { guardiansApi } from '@/api/guardians'
import { useToastStore } from '@/stores/toast'

const route = useRoute()
const router = useRouter()
const toast = useToastStore()

const isEdit = computed(() => !!route.params.id && route.path.includes('/edit'))
const loadingData = ref(false)
const submitting = ref(false)
const errors = ref<string[]>([])

const form = reactive({
  last_name: '',
  first_name: '',
  last_name_kana: '',
  first_name_kana: '',
  relationship: '',
  language: '',
  school: '',
  phone_primary: '',
  phone_secondary: '',
  email_primary: '',
  email_secondary: '',
  prefecture: '',
  address_line1: '',
  address_line2: '',
  contact_hours: '',
  contact_preference: '',
  line_linked: false,
  notes: '',
  internal_memo: '',
  legacy_id_suitecrm: '',
  legacy_id_v2: '',
  consent_status: 'registered',
  consent_method: '',
  consent_date: '',
  edit_reason: '',
  state_version: 1,
})

async function load() {
  if (!isEdit.value) return
  loadingData.value = true
  try {
    const res = await guardiansApi.get(Number(route.params.id))
    const g = res.data.data
    Object.assign(form, {
      last_name: g.last_name ?? '',
      first_name: g.first_name ?? '',
      last_name_kana: g.last_name_kana ?? '',
      first_name_kana: g.first_name_kana ?? '',
      relationship: g.relationship ?? '',
      language: g.language ?? '',
      school: g.school ?? '',
      phone_primary: g.phone_primary ?? '',
      phone_secondary: g.phone_secondary ?? '',
      email_primary: g.email_primary ?? '',
      email_secondary: g.email_secondary ?? '',
      prefecture: g.prefecture ?? '',
      address_line1: g.address_line1 ?? '',
      address_line2: g.address_line2 ?? '',
      contact_hours: g.contact_hours ?? '',
      contact_preference: g.contact_preference ?? '',
      line_linked: g.line_linked ?? false,
      notes: g.notes ?? '',
      internal_memo: g.internal_memo ?? '',
      legacy_id_suitecrm: g.legacy_id_suitecrm ?? '',
      legacy_id_v2: g.legacy_id_v2 ?? '',
      consent_status: g.consent_status ?? 'registered',
      consent_method: g.consent_method ?? '',
      consent_date: g.consent_date ? String(g.consent_date).substring(0, 10) : '',
      state_version: g.state_version ?? 1,
    })
  } catch {
    errors.value = ['データの読み込みに失敗しました']
  } finally {
    loadingData.value = false
  }
}

async function submit() {
  errors.value = []
  submitting.value = true
  try {
    if (isEdit.value) {
      await guardiansApi.update(Number(route.params.id), { ...form })
      toast.success('保護者情報を更新しました')
      router.push(`/guardians/${route.params.id}`)
    } else {
      const res = await guardiansApi.create({ ...form })
      toast.success('保護者を登録しました')
      router.push(`/guardians/${res.data.data.id}`)
    }
  } catch (e: unknown) {
    const err = e as { response?: { data?: { error?: { details?: Record<string, string[]> }; message?: string }; status?: number } }
    if (err.response?.status === 422) {
      const details = err.response?.data?.error?.details
      if (details) {
        errors.value = Object.values(details).flat()
      } else {
        errors.value = ['入力内容を確認してください']
      }
    } else if (err.response?.status === 409) {
      errors.value = ['他のユーザーが同時に編集しました。ページを再読み込みして再試行してください。']
    } else {
      errors.value = [err.response?.data?.message ?? '保存に失敗しました']
    }
  } finally {
    submitting.value = false
  }
}

onMounted(load)
</script>

<style scoped>
.required {
  color: var(--color-danger);
  margin-left: 2px;
}
</style>
