<template>
  <div class="app-layout">
    <!-- サイドバー -->
    <aside class="sidebar">
      <div class="sidebar-brand">
        <div class="brand-logo">J</div>
        <div>
          <div class="brand-name">J PREP</div>
          <div class="brand-sub">新CRMシステム</div>
        </div>
      </div>

      <!-- ダッシュボード -->
      <RouterLink to="/dashboard" class="nav-item" :class="{ active: route.path === '/dashboard' }">
        📊 ダッシュボード
      </RouterLink>

      <!-- システム管理 -->
      <div class="nav-group-label">システム管理</div>
      <RouterLink to="/users" class="nav-item" :class="{ active: route.path.startsWith('/users') }">
        👥 ユーザー・ロール管理
      </RouterLink>

      <!-- 生徒・受講 -->
      <div class="nav-group-label">生徒・受講</div>
      <RouterLink to="/students" class="nav-item" :class="{ active: route.path.startsWith('/students') }">
        🎓 在籍生徒管理
      </RouterLink>
      <RouterLink to="/guardians" class="nav-item" :class="{ active: route.path.startsWith('/guardians') }">
        👪 保護者管理
      </RouterLink>

      <!-- メンテナンス（管理者のみ） -->
      <template v-if="auth.isAdmin || auth.isHeadAdmin">
        <div class="nav-group-label">メンテナンス</div>
        <RouterLink to="/maintenance/workflows" class="nav-item" :class="{ active: route.path === '/maintenance/workflows' }">
          🔄 ワークフロー
        </RouterLink>
        <RouterLink to="/maintenance/business-flows" class="nav-item" :class="{ active: route.path === '/maintenance/business-flows' }">
          📋 業務フロー
        </RouterLink>
        <RouterLink to="/maintenance/options" class="nav-item" :class="{ active: route.path === '/maintenance/options' }">
          🗂️ 選択肢管理
        </RouterLink>
        <RouterLink to="/maintenance/mail-server" class="nav-item" :class="{ active: route.path === '/maintenance/mail-server' }">
          📧 メールサーバー設定
        </RouterLink>
        <RouterLink to="/maintenance/file-server" class="nav-item" :class="{ active: route.path === '/maintenance/file-server' }">
          🗄️ ファイルサーバー設定
        </RouterLink>
      </template>
    </aside>

    <!-- ヘッダー -->
    <header class="app-header">
      <nav class="breadcrumb-nav">
        <span>J PREP CRM</span>
        <span>/</span>
        <span>{{ breadcrumb }}</span>
      </nav>
      <div class="header-right">
        <!-- カラースキーム切り替え -->
        <button class="btn btn-sm btn-secondary" @click="toggleColorScheme" title="ライト/ダーク切り替え" style="font-size:16px;border:none;background:none;cursor:pointer;">
          {{ isDark ? '☀️' : '🌙' }}
        </button>
        <!-- ユーザー情報 -->
        <div class="d-flex align-items-center gap-2" style="cursor:pointer;" @click="showUserMenu = !showUserMenu">
          <div class="user-avatar">{{ auth.user?.full_name?.charAt(0) ?? 'U' }}</div>
          <div style="font-size:12px;">
            <div style="font-weight:600;">{{ auth.user?.full_name }}</div>
            <div style="color:var(--color-text-secondary);">{{ roleLabel(auth.user?.role ?? '') }}</div>
          </div>
        </div>
        <!-- ユーザーメニュー -->
        <div v-if="showUserMenu" class="crm-card" style="position:absolute;top:52px;right:1rem;min-width:160px;z-index:200;padding:0.5rem 0;">
          <button class="nav-item" @click="auth.logout()">🚪 ログアウト</button>
        </div>
      </div>
    </header>

    <!-- メインコンテンツ -->
    <main class="main-content" @click="showUserMenu = false">
      <RouterView />
    </main>
  </div>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { RouterLink, RouterView, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()
const showUserMenu = ref(false)

const isDark = ref(document.documentElement.classList.contains('dark'))

function toggleColorScheme() {
  if (isDark.value) {
    document.documentElement.classList.remove('dark')
    localStorage.setItem('colorScheme', 'light')
    isDark.value = false
  } else {
    document.documentElement.classList.add('dark')
    localStorage.setItem('colorScheme', 'dark')
    isDark.value = true
  }
}

function roleLabel(role: string): string {
  const map: Record<string, string> = {
    system_admin: 'システム管理者',
    head_admin: '本部管理者',
    branch_admin: '校舎管理者',
    staff: '教室スタッフ',
  }
  return map[role] ?? role
}

const breadcrumb = computed(() => {
  const p = route.path
  if (p.startsWith('/users')) return 'ユーザー・ロール管理'
  if (p.startsWith('/students')) return '在籍生徒管理'
  if (p.startsWith('/guardians')) return '保護者管理'
  if (p.startsWith('/maintenance/workflows')) return 'ワークフロー'
  if (p.startsWith('/maintenance/business-flows')) return '業務フロー'
  if (p.startsWith('/maintenance/options')) return '選択肢管理'
  if (p.startsWith('/maintenance/mail-server')) return 'メールサーバー設定'
  if (p.startsWith('/maintenance/file-server')) return 'ファイルサーバー設定'
  if (p === '/dashboard') return 'ダッシュボード'
  return ''
})
</script>
