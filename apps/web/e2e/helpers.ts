import { expect, type Page } from '@playwright/test'

export async function login(page: Page, username: string, password: string) {
  await page.goto('/')
  await page.evaluate(() => localStorage.clear())
  await page.goto('/')
  await page.fill('input[autocomplete=username]', username)
  await page.fill('input[autocomplete=current-password]', password)
  await page.click('button[type=submit]')
  await expect(page).not.toHaveURL(/\/$/)
}

/** A toast on screen whose text matches */
export const toast = (page: Page, text: RegExp) =>
  page.locator('.Vue-Toastification__toast-body', { hasText: text })
