import { test, expect } from '@playwright/test'

test.describe('Mobile Viewport', () => {
  test.use({ viewport: { width: 375, height: 812 } })

  test('login page renders correctly at mobile width', async ({ page }) => {
    await page.goto('/login')
    await expect(page.locator('input[type="email"]')).toBeVisible()
    await expect(page.locator('input[type="password"]')).toBeVisible()
    // Form should be contained within the viewport (no horizontal overflow)
    const formBoundingBox = await page.locator('form').boundingBox()
    if (formBoundingBox) {
      expect(formBoundingBox.width).toBeLessThanOrEqual(375)
    }
  })

  test('register page renders correctly at mobile width', async ({ page }) => {
    await page.goto('/register')
    await expect(page.locator('form')).toBeVisible()
    await expect(page.locator('input[type="email"]')).toBeVisible()
    // All inputs should be visible without horizontal scroll
    const formBoundingBox = await page.locator('form').boundingBox()
    if (formBoundingBox) {
      expect(formBoundingBox.width).toBeLessThanOrEqual(375)
    }
  })

  test('navigation sidebar opens and closes on mobile', async ({ page }) => {
    // TODO: This test requires an authenticated session.
    // Steps:
    // 1. Login as test user
    // 2. Navigate to /dashboard (authenticated shell with sidebar)
    // 3. Assert sidebar is hidden by default on mobile (width < md breakpoint)
    //    — look for the sidebar toggle / hamburger button
    // 4. Click the hamburger/menu toggle button
    // 5. Assert sidebar panel is visible
    // 6. Click outside or close button
    // 7. Assert sidebar is hidden again
    //
    // The AppSidebar component toggles via mobile overlay pattern.
    // Sidebar state managed by useSidebar composable from shadcn-vue.
    await page.goto('/login')
    // Verify login page visible at mobile width as baseline
    await expect(page.locator('input[type="email"]')).toBeVisible()
  })
})
