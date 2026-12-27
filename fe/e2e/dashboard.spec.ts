import { test, expect } from '@playwright/test'

async function loginAs(page: Parameters<typeof test>[1], role: string = 'system_admin') {
  await page.goto('/login')
  await page.getByRole('button', { name: new RegExp(
    role === 'system_admin' ? 'システム管理者' :
    role === 'head_admin' ? '本部管理者' :
    role === 'branch_admin' ? '校舎管理者' : '教室スタッフ'
  ) }).click()
  await page.waitForURL(/\/dashboard/, { timeout: 15000 })
}

test.describe('ダッシュボード', () => {
  test.beforeEach(async ({ page }) => {
    await loginAs(page, 'system_admin')
  })

  test('ダッシュボードのタイトルが表示されること', async ({ page }) => {
    await expect(page.getByText('スクール運営ダッシュボード')).toBeVisible({ timeout: 15000 })
  })

  test('サイドバーのナビゲーションが表示されること', async ({ page }) => {
    await expect(page.getByText('ダッシュボード')).toBeVisible()
    await expect(page.getByText('在籍生徒管理')).toBeVisible()
    await expect(page.getByText('保護者管理')).toBeVisible()
    await expect(page.getByText('ユーザー・ロール管理')).toBeVisible()
  })

  test('メンテナンスメニューが system_admin に表示されること', async ({ page }) => {
    await expect(page.getByText('ワークフロー')).toBeVisible()
    await expect(page.getByText('業務フロー')).toBeVisible()
    await expect(page.getByText('選択肢管理')).toBeVisible()
  })

  test('期間フィルタが表示されること', async ({ page }) => {
    await expect(page.getByRole('option', { name: /今月/ })).toBeAttached()
  })

  test('在籍生徒管理リンクをクリックして遷移すること', async ({ page }) => {
    await page.getByRole('link', { name: '在籍生徒管理' }).first().click()
    await expect(page).toHaveURL(/\/students/, { timeout: 10000 })
  })

  test('保護者管理リンクをクリックして遷移すること', async ({ page }) => {
    await page.getByRole('link', { name: '保護者管理' }).first().click()
    await expect(page).toHaveURL(/\/guardians/, { timeout: 10000 })
  })

  test('ユーザー・ロール管理リンクをクリックして遷移すること', async ({ page }) => {
    await page.getByRole('link', { name: 'ユーザー・ロール管理' }).first().click()
    await expect(page).toHaveURL(/\/users/, { timeout: 10000 })
  })
})
