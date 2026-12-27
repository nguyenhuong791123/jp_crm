import { test, expect } from '@playwright/test'

test.describe('ログイン画面', () => {
  test.beforeEach(async ({ page }) => {
    await page.goto('/login')
  })

  test('ログインページが表示されること', async ({ page }) => {
    await expect(page).toHaveURL(/\/login/)
    await expect(page.getByText('J PREP 新CRMシステム')).toBeVisible()
  })

  test('デモアカウントでログインの見出しが表示されること', async ({ page }) => {
    await expect(page.getByText('デモアカウントでログイン')).toBeVisible()
  })

  test('4つのロールボタンが表示されること', async ({ page }) => {
    await expect(page.getByText('システム管理者')).toBeVisible()
    await expect(page.getByText('本部管理者')).toBeVisible()
    await expect(page.getByText('校舎管理者')).toBeVisible()
    await expect(page.getByText('教室スタッフ')).toBeVisible()
  })

  test('システム管理者でログインしてダッシュボードに遷移すること', async ({ page }) => {
    await page.getByRole('button', { name: /システム管理者/ }).click()
    await expect(page).toHaveURL(/\/dashboard/, { timeout: 15000 })
    await expect(page.getByText('スクール運営ダッシュボード')).toBeVisible({ timeout: 15000 })
  })

  test('教室スタッフでログインできること', async ({ page }) => {
    await page.getByRole('button', { name: /教室スタッフ/ }).click()
    await expect(page).toHaveURL(/\/dashboard/, { timeout: 15000 })
  })
})
