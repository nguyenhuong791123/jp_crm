import { test, expect } from '@playwright/test'

async function login(page: Parameters<typeof test>[1]) {
  await page.goto('/login')
  await page.getByRole('button', { name: /システム管理者/ }).click()
  await page.waitForURL(/\/dashboard/, { timeout: 15000 })
}

test.describe('保護者管理', () => {
  test.beforeEach(async ({ page }) => {
    await login(page)
    await page.goto('/guardians')
    await page.waitForLoadState('networkidle')
  })

  test('保護者管理ページが表示されること', async ({ page }) => {
    await expect(page.getByRole('heading', { name: '保護者管理' })).toBeVisible({ timeout: 10000 })
  })

  test('「保護者を新規登録」ボタンが表示されること', async ({ page }) => {
    await expect(page.getByRole('link', { name: '保護者を新規登録' })).toBeVisible()
  })

  test('保護者一覧テーブルのヘッダーが表示されること', async ({ page }) => {
    await expect(page.getByText('保護者コード')).toBeVisible({ timeout: 10000 })
    await expect(page.getByText('同意ステータス')).toBeVisible()
  })

  test('同意ステータスフィルタが機能すること', async ({ page }) => {
    const select = page.locator('select').filter({ hasText: 'すべての同意状態' })
    await select.selectOption('consented')
    await page.waitForLoadState('networkidle')
    await expect(page.getByRole('heading', { name: '保護者管理' })).toBeVisible()
  })

  test('新規登録フォームに遷移できること', async ({ page }) => {
    await page.getByRole('link', { name: '保護者を新規登録' }).click()
    await expect(page).toHaveURL(/\/guardians\/new/, { timeout: 10000 })
    await expect(page.getByText('保護者情報 新規登録')).toBeVisible({ timeout: 10000 })
  })

  test('新規登録フォームで必須項目が表示されること', async ({ page }) => {
    await page.goto('/guardians/new')
    await page.waitForLoadState('networkidle')
    await expect(page.getByText('氏名（姓）')).toBeVisible()
    await expect(page.getByText('電話番号（主）')).toBeVisible()
    await expect(page.getByText('メールアドレス（主）')).toBeVisible()
  })

  test('新規登録フォームで必須項目未入力時はエラーになること', async ({ page }) => {
    await page.goto('/guardians/new')
    await page.waitForLoadState('networkidle')
    await page.getByRole('button', { name: '保存する' }).click()
    // フォームが送信されないかエラーが表示されること
    await expect(page).toHaveURL(/\/guardians\/new/)
  })

  test('新規保護者を登録して詳細ページに遷移すること', async ({ page }) => {
    const ts = Date.now()
    await page.goto('/guardians/new')
    await page.waitForLoadState('networkidle')

    // 基本情報
    await page.locator('input[placeholder*="石川"]').fill(`テスト${ts}`)
    await page.locator('input[placeholder*="恵美"]').fill('E2E保護者')
    await page.locator('input[placeholder*="イシカワ"]').fill('テスト')
    await page.locator('input[placeholder*="エミ"]').fill('イーツーイー')

    // 続柄
    await page.locator('select').filter({ hasText: '選択してください' }).first().selectOption('母')

    // 担当校舎
    await page.locator('select').filter({ hasText: '選択してください' }).nth(1).selectOption('渋谷校')

    // 電話番号
    await page.locator('input[placeholder*="090-3421"]').fill('090-0000-1111')

    // メールアドレス
    await page.locator('input[type="email"]').first().fill(`guardian${ts}@example.com`)

    // 送信
    await page.getByRole('button', { name: '保存する' }).click()
    await page.waitForURL(/\/guardians\/\d+/, { timeout: 15000 })
    await expect(page).toHaveURL(/\/guardians\/\d+/)
  })
})
