import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/login',
      name: 'login',
      component: () => import('@/views/LoginView.vue'),
      meta: { public: true },
    },
    {
      path: '/',
      component: () => import('@/layouts/AppLayout.vue'),
      meta: { requiresAuth: true },
      children: [
        { path: '', redirect: '/dashboard' },
        { path: 'dashboard', name: 'dashboard', component: () => import('@/views/DashboardView.vue') },
        // ユーザー管理
        { path: 'users', name: 'users', component: () => import('@/views/users/UserListView.vue') },
        { path: 'users/invite', name: 'users-invite', component: () => import('@/views/users/UserInviteView.vue') },
        { path: 'users/:id', name: 'users-detail', component: () => import('@/views/users/UserDetailView.vue') },
        { path: 'users/:id/edit', name: 'users-edit', component: () => import('@/views/users/UserEditView.vue') },
        // 在籍生徒管理
        { path: 'students', name: 'students', component: () => import('@/views/students/StudentListView.vue') },
        { path: 'students/new', name: 'students-new', component: () => import('@/views/students/StudentFormView.vue') },
        { path: 'students/:id', name: 'students-detail', component: () => import('@/views/students/StudentDetailView.vue') },
        { path: 'students/:id/edit', name: 'students-edit', component: () => import('@/views/students/StudentFormView.vue') },
        // 保護者管理
        { path: 'guardians', name: 'guardians', component: () => import('@/views/guardians/GuardianListView.vue') },
        { path: 'guardians/new', name: 'guardians-new', component: () => import('@/views/guardians/GuardianFormView.vue') },
        { path: 'guardians/:id', name: 'guardians-detail', component: () => import('@/views/guardians/GuardianDetailView.vue') },
        { path: 'guardians/:id/edit', name: 'guardians-edit', component: () => import('@/views/guardians/GuardianFormView.vue') },
        // メンテナンス (管理者のみ)
        { path: 'maintenance/workflows', name: 'workflows', component: () => import('@/views/maintenance/WorkflowListView.vue') },
        { path: 'maintenance/workflows/:id', name: 'workflows-detail', component: () => import('@/views/maintenance/WorkflowDetailView.vue') },
        { path: 'maintenance/business-flows', name: 'business-flows', component: () => import('@/views/maintenance/BusinessFlowListView.vue') },
        { path: 'maintenance/business-flows/:id', name: 'business-flows-detail', component: () => import('@/views/maintenance/BusinessFlowDetailView.vue') },
        { path: 'maintenance/options', name: 'options', component: () => import('@/views/maintenance/OptionListView.vue') },
        { path: 'maintenance/options/:id', name: 'options-detail', component: () => import('@/views/maintenance/OptionDetailView.vue') },
        { path: 'maintenance/mail-server', name: 'mail-server', component: () => import('@/views/maintenance/MailServerView.vue') },
        { path: 'maintenance/file-server', name: 'file-server', component: () => import('@/views/maintenance/FileServerView.vue') },
      ],
    },
    { path: '/:pathMatch(.*)*', redirect: '/dashboard' },
  ],
})

router.beforeEach((to, _from, next) => {
  const auth = useAuthStore()
  if (!to.meta.public && !auth.isLoggedIn) {
    next('/login')
  } else if (to.path === '/login' && auth.isLoggedIn) {
    next('/dashboard')
  } else {
    next()
  }
})

export default router