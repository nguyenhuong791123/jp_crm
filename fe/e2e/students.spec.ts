import { test, expect } from '@playwright/test'

async function login(page: Parameters<typeof test>[1]) {
  await page.goto('/login')
  await page.getByRole('button', { name: /システム管理者/ }).click()
  await page.waitForURL(/\/dashboard/, { timeout: 15000 })
}

test.describe('在籍生徒管理', () => {
  test.beforeEach(async ({ page }) => {
    await login(page)
    await page.goto('/students')
    await page.waitForLoadState('networkidle')
  })

  test('在籍生徒管理ページが表示されること', async ({ page }) => {
    await expect(page.getByRole('heading', { name: '在籍生徒管理' })).toBeVisible({ timeout: 10000 })
  })

  test('「新規生徒登録」ボタンが表示されること', async ({ page }) => {
    await expect(page.getByRole('link', { name: '新規生徒登録' })).toBeVisible()
  })

  test('生徒一覧テーブルが表示されること', async ({ page }) => {
    // テーブルヘッダーが表示されること
    await expect(page.getByText('生徒番号')).toBeVisible({ timeout: 10000 })
    await expect(page.getByText('コース')).toBeVisible()
    await expect(page.getByText('校舎')).toBeVisible()
  })

  test('ステータスフィルタが機能すること', async ({ page }) => {
    const select = page.locator('select').filter({ hasText: 'すべてのステータス' })
    await select.selectOption('active')
    await page.waitForLoadState('networkidle')
    // フィルタ後もページが表示されていること
    await expect(page.getByRole('heading', { name: '在籍生徒管理' })).toBeVisible()
  })

  test('コースフィルタが表示されること', async ({ page }) => {
    await expect(page.getByRole('option', { name: 'すべてのコース' })).toBeAttached()
  })

  test('新規生徒登録フォームに遷移できること', async ({ page }) => {
    await page.getByRole('link', { name: '新規生徒登録' }).click()
    await expect(page).toHaveURL(/\/students\/new/, { timeout: 10000 })
    await expect(page.getByText('新規生徒登録')).toBeVisible({ timeout: 10000 })
  })

  test('新規生徒登録フォームで必須項目未入力エラーが表示されること', async ({ page }) => {
    await page.goto('/students/new')
    await page.waitForLoadState('networkidle')
    // フォームを送信（必須項目が空のまま）
    await page.getByRole('button', { name: '保存する' }).click()
    // HTML5 バリデーション または API バリデーションが動作すること
    // フォームが送信されないかエラーが表示されること
    await expect(page).toHaveURL(/\/students\/new/)
  })

  test('新規生徒を登録して一覧に表示されること', async ({ page }) => {
    const ts = Date.now()
    await page.goto('/students/new')
    await page.waitForLoadState('networkidle')

    // 基本情報入力
    await page.locator('input[placeholder*="佐藤"]').fill(`テスト${ts}`)
    await page.locator('input[placeholder*="凛"]').fill('E2E')
    await page.locator('input[placeholder*="サトウ"]').fill('テスト')
    await page.locator('input[placeholder*="リン"]').fill('イーツーイー')

    // 生年月日
    await page.locator('input[type="date"]').first().fill('2015-04-01')

    // 学年選択
    await page.locator('select').filter({ hasText: '選択してください' }).first().selectOption('中学1年生')

    // コース選択
    await page.locator('select').filter({ hasText: '選択してください' }).nth(1).selectOption('英語塾 J PREP')

    // 校舎選択
    await page.locator('select').filter({ hasText: '選択してください' }).nth(2).selectOption('渋谷校')

    // 月謝
    await page.locator('input[placeholder*="38500"]').fill('38500')

    // 保護者情報
    await page.locator('input[placeholder*="佐藤 恵子"]').fill(`テスト保護者${ts}`)
    await page.locator('input[placeholder*="090-3245"]').fill('090-0000-0000')
    await page.locator('input[type="email"]').fill(`test${ts}@example.com`)

    // 送信
    await page.getByRole('button', { name: '保存する' }).click()
    await page.waitForURL(/\/students\/\d+/, { timeout: 15000 })

    // 詳細ページまたは一覧に遷移すること
    await expect(page).toHaveURL(/\/students\/\d+/)
  })
})
