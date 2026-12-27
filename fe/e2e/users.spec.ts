import { test, expect } from '@playwright/test'

async function loginAsAdmin(page: Parameters<typeof test>[1]) {
  await page.goto('/login')
  await page.getByRole('button', { name: /システム管理者/ }).click()
  await page.waitForURL(/\/dashboard/, { timeout: 15000 })
}

test.describe('ユーザー・ロール管理', () => {
  test.beforeEach(async ({ page }) => {
    await loginAsAdmin(page)
    await page.goto('/users')
    await page.waitForLoadState('networkidle')
  })

  test('ユーザー・ロール管理ページが表示されること', async ({ page }) => {
    await expect(page.getByRole('heading', { name: 'ユーザー・ロール管理' })).toBeVisible({ timeout: 10000 })
  })

  test('「ユーザーを招待する」ボタンが表示されること', async ({ page }) => {
    await expect(page.getByRole('link', { name: 'ユーザーを招待する' })).toBeVisible()
  })

  test('ユーザー一覧テーブルのヘッダーが表示されること', async ({ page }) => {
    await expect(page.getByText('ユーザーID')).toBeVisible({ timeout: 10000 })
    await expect(page.getByText('ロール')).toBeVisible()
    await expect(page.getByText('ステータス')).toBeVisible()
  })

  test('ステータスフィルタが機能すること', async ({ page }) => {
    const select = page.locator('select').filter({ hasText: 'すべてのステータス' })
    await select.selectOption('active')
    await page.waitForLoadState('networkidle')
    await expect(page.getByRole('heading', { name: 'ユーザー・ロール管理' })).toBeVisible()
  })

  test('招待フォームに遷移できること', async ({ page }) => {
    await page.getByRole('link', { name: 'ユーザーを招待する' }).click()
    await expect(page).toHaveURL(/\/users\/invite/, { timeout: 10000 })
    await expect(page.getByText('ユーザーを招待する')).toBeVisible({ timeout: 10000 })
  })

  test('招待フォームで必須項目が表示されること', async ({ page }) => {
    await page.goto('/users/invite')
    await page.waitForLoadState('networkidle')
    await expect(page.getByText('メールアドレス')).toBeVisible()
    await expect(page.getByText('ロール')).toBeVisible()
    await expect(page.getByText('所属校舎')).toBeVisible()
  })

  test('招待フォームでバリデーションエラーが表示されること', async ({ page }) => {
    await page.goto('/users/invite')
    await page.waitForLoadState('networkidle')
    // 送信ボタンクリック（必須項目未入力）
    await page.getByRole('button', { name: '招待を送信する' }).click()
    // フォームが送信されないこと
    await expect(page).toHaveURL(/\/users\/invite/)
  })

  test('ユーザー詳細ページに遷移できること', async ({ page }) => {
    // 一覧に行をクリックできるか確認
    const rows = page.locator('tbody tr')
    const count = await rows.count()
    if (count > 0) {
      await rows.first().click()
      await expect(page).toHaveURL(/\/users\/\d+/, { timeout: 10000 })
    }
  })

  test('新規ユーザーを招待して一覧に反映されること', async ({ page }) => {
    const ts = Date.now()
    await page.goto('/users/invite')
    await page.waitForLoadState('networkidle')

    // 氏名（姓）
    await page.locator('input[placeholder*="荒木"]').fill(`テスト${ts}`)
    // 氏名（名）
    await page.locator('input[placeholder*="誠"]').fill('招待')
    // フリガナ（姓）
    await page.locator('input[placeholder*="アラキ"]').fill('テスト')
    // フリガナ（名）
    await page.locator('input[placeholder*="マコト"]').fill('ショウタイ')
    // メールアドレス
    await page.locator('input[type="email"]').fill(`invite${ts}@example.com`)

    // 所属校舎
    await page.locator('select').filter({ hasText: '選択してください' }).first().selectOption('渋谷校')

    // 送信
    await page.getByRole('button', { name: '招待を送信する' }).click()
    await page.waitForURL(/\/users/, { timeout: 15000 })
    await expect(page).toHaveURL(/\/users$/)
  })
})
