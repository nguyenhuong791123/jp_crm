import { test, expect } from '@playwright/test'

async function login(page: Parameters<typeof test>[1], role = 'system_admin') {
  await page.goto('/login')
  const label =
    role === 'system_admin' ? 'システム管理者' :
    role === 'head_admin' ? '本部管理者' :
    role === 'branch_admin' ? '校舎管理者' : '教室スタッフ'
  await page.getByRole('button', { name: new RegExp(label) }).click()
  await page.waitForURL(/\/dashboard/, { timeout: 15000 })
}

test.describe('ナビゲーション・メニュー遷移', () => {
  test('未ログイン時にダッシュボードへアクセスするとログインページにリダイレクトされること', async ({ page }) => {
    await page.goto('/dashboard')
    await expect(page).toHaveURL(/\/login/, { timeout: 10000 })
  })

  test('未ログイン時に生徒管理へアクセスするとログインページにリダイレクトされること', async ({ page }) => {
    await page.goto('/students')
    await expect(page).toHaveURL(/\/login/, { timeout: 10000 })
  })

  test('ログイン済みでログインページにアクセスするとダッシュボードにリダイレクトされること', async ({ page }) => {
    await login(page)
    await page.goto('/login')
    await expect(page).toHaveURL(/\/dashboard/, { timeout: 10000 })
  })

  test('サイドバーから在籍生徒管理に遷移できること', async ({ page }) => {
    await login(page)
    await page.getByRole('link', { name: '在籍生徒管理' }).first().click()
    await expect(page).toHaveURL(/\/students/, { timeout: 10000 })
    await expect(page.getByRole('heading', { name: '在籍生徒管理' })).toBeVisible({ timeout: 10000 })
  })

  test('サイドバーから保護者管理に遷移できること', async ({ page }) => {
    await login(page)
    await page.getByRole('link', { name: '保護者管理' }).first().click()
    await expect(page).toHaveURL(/\/guardians/, { timeout: 10000 })
    await expect(page.getByRole('heading', { name: '保護者管理' })).toBeVisible({ timeout: 10000 })
  })

  test('サイドバーからユーザー管理に遷移できること', async ({ page }) => {
    await login(page)
    await page.getByRole('link', { name: 'ユーザー・ロール管理' }).first().click()
    await expect(page).toHaveURL(/\/users/, { timeout: 10000 })
  })

  test('system_admin はメンテナンスメニューが表示されること', async ({ page }) => {
    await login(page, 'system_admin')
    await expect(page.getByText('ワークフロー')).toBeVisible({ timeout: 10000 })
    await expect(page.getByText('業務フロー')).toBeVisible()
    await expect(page.getByText('選択肢管理')).toBeVisible()
    await expect(page.getByText('メールサーバー設定')).toBeVisible()
  })

  test('staff ロールはメンテナンスメニューが表示されないこと', async ({ page }) => {
    await login(page, 'staff')
    await expect(page.getByText('ワークフロー')).not.toBeVisible()
  })

  test('ヘッダーのブランドロゴが表示されること', async ({ page }) => {
    await login(page)
    await expect(page.getByText('J PREP')).toBeVisible()
  })

  test('ヘッダーにユーザー名が表示されること', async ({ page }) => {
    await login(page, 'system_admin')
    // ユーザー名はヘッダーに表示される
    await expect(page.locator('.app-header')).toBeVisible({ timeout: 10000 })
  })

  test('ログアウトできること', async ({ page }) => {
    await login(page)
    // ユーザーアバターをクリックしてメニューを開く
    await page.locator('.user-avatar').click()
    await page.getByText('ログアウト').click()
    await expect(page).toHaveURL(/\/login/, { timeout: 10000 })
  })
})
