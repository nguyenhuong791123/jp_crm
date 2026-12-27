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

      <nav>
        <div class="nav-group-label">メインメニュー</div>
        <router-link to="/dashboard" class="nav-item" active-class="active">
          <span>📊</span> ダッシュボード
        </router-link>
        <router-link to="/students" class="nav-item" active-class="active">
          <span>🎓</span> 在籍生徒管理
        </router-link>
        <router-link to="/guardians" class="nav-item" active-class="active">
          <span>👨‍👩‍👧</span> 保護者管理
        </router-link>

        <template v-if="auth.isBranchAdmin">
          <div class="nav-group-label">管理者メニュー</div>
          <router-link to="/users" class="nav-item" active-class="active">
            <span>👥</span> ユーザー・ロール管理
          </router-link>
        </template>

        <template v-if="auth.isAdmin">
          <div class="nav-group-label">メンテナンス</div>
          <router-link to="/maintenance/workflows" class="nav-item" active-class="active">
            <span>🔄</span> ワークフロー
          </router-link>
          <router-link to="/maintenance/business-flows" class="nav-item" active-class="active">
            <span>📋</span> 業務フロー
          </router-link>
          <router-link to="/maintenance/options" class="nav-item" active-class="active">
            <span>📝</span> 選択肢管理
          </router-link>
          <router-link to="/maintenance/mail-server" class="nav-item" active-class="active">
            <span>📧</span> メールサーバー設定
          </router-link>
          <router-link to="/maintenance/file-server" class="nav-item" active-class="active">
            <span>📁</span> ファイルサーバー設定
          </router-link>
        </template>
      </nav>
    </aside>

    <!-- ヘッダー -->
    <header class="app-header">
      <nav class="breadcrumb-nav">
        <span>{{ breadcrumb }}</span>
      </nav>
      <div class="header-right">
        <span style="font-size:12px;color:var(--color-text-secondary);">{{ auth.user?.full_name }}</span>
        <div class="user-avatar" @click="toggleUserMenu">
          {{ auth.user?.full_name?.charAt(0) ?? '?' }}
        </div>
        <!-- ユーザーメニュー -->
        <div v-if="showUserMenu" class="user-menu" style="position:absolute;top:52px;right:1rem;background:var(--color-surface);border:1px solid var(--color-border);border-radius:var(--radius-card);box-shadow:var(--shadow-card);min-width:160px;z-index:200;">
          <div style="padding:0.75rem 1rem;border-bottom:1px solid var(--color-border);font-size:13px;font-weight:600;">{{ auth.user?.full_name }}</div>
          <div style="padding:0.5rem;font-size:12px;color:var(--color-text-secondary);padding-left:1rem;">{{ roleLabel(auth.user?.role ?? '') }}</div>
          <button class="nav-item" style="width:100%;padding:0.5rem 1rem;border-radius:0;" @click="handleLogout">
            <span>🚪</span> ログアウト
          </button>
        </div>
      </div>
    </header>

    <!-- メインコンテンツ -->
    <main class="main-content">
      <router-view />
    </main>
  </div>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()
const showUserMenu = ref(false)

const breadcrumb = computed(() => {
  const map: Record<string, string> = {
    '/dashboard': 'ダッシュボード',
    '/students': '在籍生徒管理',
    '/guardians': '保護者管理',
    '/users': 'ユーザー・ロール管理',
    '/maintenance/workflows': 'ワークフロー管理',
    '/maintenance/business-flows': '業務フロー管理',
    '/maintenance/options': '選択肢管理',
    '/maintenance/mail-server': 'メールサーバー設定',
    '/maintenance/file-server': 'ファイルサーバー設定',
  }
  return map[route.path] ?? route.path
})

function toggleUserMenu() {
  showUserMenu.value = !showUserMenu.value
}

function handleLogout() {
  showUserMenu.value = false
  auth.logout()
}

function roleLabel(role: string): string {
  const labels: Record<string, string> = {
    system_admin: 'システム管理者',
    head_admin: '本部管理者',
    branch_admin: '校舎管理者',
    staff: '教室スタッフ',
  }
  return labels[role] ?? role
}
</script>
