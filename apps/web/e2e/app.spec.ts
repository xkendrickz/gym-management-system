import { expect, test } from '@playwright/test'
import { login, toast } from './helpers'
import { INSTRUKTUR, MEMBER } from './seed'

test('a guest sees the weekly schedule without signing in', async ({ page }) => {
  await page.goto('/jadwal')
  await expect(page.getByText('Yoga').first()).toBeVisible()
  await expect(page.getByText(INSTRUKTUR.name).first()).toBeVisible()
})

test('FR-BKG-03 a member books a class session and cancels it', async ({ page }) => {
  await login(page, MEMBER.username, MEMBER.password)
  await expect(page).toHaveURL(/\/member/)

  // The last session of the week: it can be booked and cancelled whatever the time of day
  await page.getByRole('button', { name: 'Booking' }).last().click()
  await page.getByRole('button', { name: 'Ya, booking' }).click()
  await expect(toast(page, /berhasil/i)).toBeVisible()

  page.once('dialog', (d) => d.accept())
  await page.getByRole('button', { name: 'Batal' }).first().click()
  await expect(toast(page, /dibatalkan/i)).toBeVisible()
})

test('FR-BKG-01 a member books a gym slot and cancels it', async ({ page }) => {
  await login(page, MEMBER.username, MEMBER.password)
  await page.click('a.nav-tab:has-text("Gym")')
  // The day after tomorrow, so the booking can still be cancelled (FR-BKG-02)
  await page.locator('button.date-chip').nth(2).click()
  await page.locator('button.slot:not([disabled])').first().click()

  await expect(toast(page, /berhasil/i)).toBeVisible()
  await expect(page.getByText('Booking Gym Saya')).toBeVisible()

  page.once('dialog', (d) => d.accept())
  await page.getByRole('button', { name: 'Batal' }).first().click()
  await expect(toast(page, /dibatalkan/i)).toBeVisible()
})

test('FR-LEV-01 an instructor asks for leave from their schedule', async ({ page }) => {
  await login(page, INSTRUKTUR.username, INSTRUKTUR.password)
  await expect(page).toHaveURL(/\/instruktur/)
  await page.click('a.nav-tab:has-text("Jadwal")')
  await page.getByRole('button', { name: 'Ajukan izin' }).first().click()
  await page.fill('textarea', 'Sakit')
  await page.getByRole('button', { name: 'Kirim' }).click()

  await expect(toast(page, /izin/i)).toBeVisible()
  await expect(page.getByText('Menunggu keputusan MO').first()).toBeVisible()
})
