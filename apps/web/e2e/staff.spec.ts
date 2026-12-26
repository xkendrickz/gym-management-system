import { expect, request, test } from '@playwright/test'
import { login, toast } from './helpers'
import { API, INSTRUKTUR, MEMBER } from './seed'

test('FR-AUT-01 a wrong password is refused and staff land on their own portal', async ({
  page,
}) => {
  await page.goto('/')
  await page.fill('input[autocomplete=username]', 'admin')
  await page.fill('input[autocomplete=current-password]', 'salah123')
  await page.click('button[type=submit]')
  await expect(page.locator('.v-alert')).toContainText('salah')

  await login(page, 'kasir', 'kasir123')
  await expect(page).toHaveURL(/\/kasir/)
  // FR-AUT-04: another role's page sends the kasir home
  await page.goto('/admin/pegawai')
  await expect(page).toHaveURL(/\/kasir/)
})

test('FR-ADM-03 the admin adds a class and finds it in the list', async ({ page }) => {
  const nama = `Pilates ${Date.now() % 100_000}`
  await login(page, 'admin', 'admin123')
  await page.goto('/admin/kelas/create')
  await page.locator('.v-text-field input').nth(0).fill(nama)
  await page.locator('.v-text-field input').nth(1).fill('120000')
  await page.click('button[type=submit]')

  await expect(page).toHaveURL(/\/admin\/kelas$/)
  await expect(page.getByRole('cell', { name: nama })).toBeVisible()
})

test('FR-DEP-01 the kasir tops up a balance and gets the receipt', async ({ page }) => {
  await login(page, 'kasir', 'kasir123')
  await page.goto('/kasir/depositReguler')
  await page.locator('.v-autocomplete').click()
  await page.keyboard.type(MEMBER.name.split(' ')[0]!)
  await page.locator('.v-overlay--active .v-list-item', { hasText: MEMBER.name }).click()
  await page.locator('.v-text-field input:not([readonly])').last().fill('3000000')
  await page.click('button[type=submit]')
  await page.getByRole('button', { name: 'Ya, proses' }).click()

  await expect(page).toHaveURL(/\/print\/struk\/depositReguler\/\d+/)
  const sheet = page.locator('.print-sheet')
  await expect(sheet).toContainText('STRUK DEPOSIT REGULER')
  await expect(sheet).toContainText(MEMBER.name)
  // 300,000 bonus for 3,000,000 when the balance was at least 500,000
  await expect(sheet).toContainText(/Bonus Deposit\s*Rp\s?300\.000/)
})

test('FR-DEP-02 the kasir sells a class package and gets the receipt', async ({ page }) => {
  // A new class, so the member has no usable package for it yet
  const nama = `Paket ${Date.now() % 100_000}`
  await login(page, 'admin', 'admin123')
  await page.goto('/admin/kelas/create')
  await page.locator('.v-text-field input').nth(0).fill(nama)
  await page.locator('.v-text-field input').nth(1).fill('100000')
  await page.click('button[type=submit]')
  await expect(page).toHaveURL(/\/admin\/kelas$/)

  await login(page, 'kasir', 'kasir123')
  await page.goto('/kasir/depositKelas')
  await page.locator('.v-autocomplete').click()
  await page.keyboard.type(MEMBER.name.split(' ')[0]!)
  await page.locator('.v-overlay--active .v-list-item', { hasText: MEMBER.name }).click()
  await page.locator('.v-select:not(.v-autocomplete)').nth(0).click()
  await page.locator('.v-overlay--active .v-list-item', { hasText: nama }).click()
  await page.locator('.v-select:not(.v-autocomplete)').nth(1).click()
  await page.locator('.v-overlay--active .v-list-item', { hasText: '6 sesi' }).click()
  await expect(page.locator('.total')).toContainText(/Rp\s?500\.000/)
  await page.click('button[type=submit]')
  await page.getByRole('button', { name: 'Ya, proses' }).click()

  await expect(page).toHaveURL(/\/print\/struk\/depositKelas\/\d+/)
  const sheet = page.locator('.print-sheet')
  await expect(sheet).toContainText('STRUK DEPOSIT KELAS')
  await expect(sheet).toContainText(nama)
  await expect(sheet).toContainText('6 sesi')
})

test('FR-MEM-04 a new member is registered, activated and seen in the day list', async ({
  page,
}) => {
  const kode = Date.now() % 1_000_000
  const nama = `Baru ${kode}`
  await login(page, 'kasir', 'kasir123')
  await page.goto('/kasir/member/create')
  await page.getByLabel('Nama').fill(nama)
  await page.getByLabel('Alamat').fill('Jl. Melati 1')
  await page.getByLabel('Tanggal lahir').fill('1999-01-01')
  await page.getByLabel('Telepon').fill('081234567890')
  await page.getByLabel('Email').fill(`baru${kode}@example.com`)
  await page.getByLabel('Username').fill(`baru${kode}`)
  await page.getByLabel('Password', { exact: true }).fill('rahasia123')
  await page.click('button[type=submit]')

  // Straight to the member's page, and the sale already knows who it is for
  await expect(page).toHaveURL(/\/kasir\/member\/\d+$/)
  const detail = page.url()
  await page.getByRole('link', { name: 'Aktivasi', exact: true }).last().click()
  await expect(page.locator('.v-autocomplete')).toContainText(nama)
  await page.click('button[type=submit]')
  await page.getByRole('button', { name: 'Ya, aktivasi' }).click()
  await expect(page.locator('.print-sheet')).toContainText('STRUK AKTIVASI')
  await page.getByRole('button', { name: 'Kembali' }).click()
  await expect(page).toHaveURL(detail)
  await expect(page.getByText(/^Sampai /)).toBeVisible()

  await page.goto('/kasir/transaksi')
  await page.getByPlaceholder('Cari no struk').fill(nama)
  await page.getByRole('row', { name: nama }).getByRole('button', { name: 'Cetak struk' }).click()
  await expect(page.locator('.print-sheet')).toContainText(nama)
})

test('FR-DEP-05 a mistyped top-up is voided once the MO approves', async ({ page }) => {
  const alasan = `Salah ketik ${Date.now() % 100_000}`
  await login(page, 'kasir', 'kasir123')
  await page.goto('/kasir/depositReguler')
  await page.locator('.v-autocomplete').click()
  await page.keyboard.type(MEMBER.name.split(' ')[0]!)
  await page.locator('.v-overlay--active .v-list-item', { hasText: MEMBER.name }).click()
  await page.locator('.v-text-field input:not([readonly])').last().fill('123000')
  await page.click('button[type=submit]')
  await page.getByRole('button', { name: 'Ya, proses' }).click()
  await expect(page.locator('.print-sheet')).toContainText('STRUK DEPOSIT REGULER')

  await page.goto('/kasir/transaksi')
  const row = page.getByRole('row', { name: /123\.000/ }).first()
  await row.getByRole('button', { name: /^Batalkan/ }).click()
  await page.getByLabel('Alasan pembatalan').fill(alasan)
  await page.getByRole('button', { name: 'Ajukan ke MO' }).click()
  await expect(row).toContainText('Pembatalan menunggu MO')

  await login(page, 'mo', 'mo123')
  const pending = page.getByRole('listitem').filter({ hasText: alasan })
  await pending.getByRole('link', { name: 'Tinjau' }).click()
  await pending.getByRole('button', { name: 'Setujui' }).click()
  await page.getByRole('button', { name: 'Ya, batalkan transaksi' }).click()
  await expect(page.getByRole('row', { name: new RegExp(alasan) })).toContainText('Dibatalkan')
})

test('FR-BKG-05 the kasir books a class for a member and cancels it', async ({ page }) => {
  await login(page, 'kasir', 'kasir123')
  await page.goto('/kasir/member')
  await page.getByRole('link', { name: MEMBER.name }).click()
  await page.getByRole('button', { name: 'Booking kelas' }).click()
  await page.locator('#f-sesi').click()
  // The last class of the week can be cancelled whatever the time of day
  await page.locator('.v-overlay--active .v-list-item', { hasText: 'sisa' }).last().click()
  await expect(page.getByText('Bayar dengan')).toBeVisible()
  await page.getByRole('button', { name: 'Booking', exact: true }).click()
  await expect(toast(page, /berhasil/i)).toBeVisible()

  await page
    .getByRole('button', { name: /^Batalkan/ })
    .first()
    .click()
  await page.getByRole('button', { name: 'Ya, batalkan' }).click()
  await expect(toast(page, /dibatalkan/i)).toBeVisible()
})

test('the Back button works right after signing in', async ({ page }) => {
  await login(page, 'admin', 'admin123')
  await expect(page).toHaveURL(/\/admin$/)
  const menu = page.getByRole('navigation', { name: /Menu/ })
  await menu.getByRole('link', { name: 'Kelas' }).click()
  await expect(page).toHaveURL(/\/admin\/kelas$/)
  await menu.getByRole('link', { name: 'Instruktur' }).click()
  await expect(page).toHaveURL(/\/admin\/instruktur$/)
  await page.goBack()
  await expect(page).toHaveURL(/\/admin\/kelas$/)
  await page.goBack()
  await expect(page).toHaveURL(/\/admin$/)
})

test('FR-MEM-03 the kasir prints a member card from the member list', async ({ page }) => {
  await login(page, 'kasir', 'kasir123')
  await page.goto('/kasir/member')
  const row = page.getByRole('row', { name: new RegExp(MEMBER.name) })
  await row.getByRole('button', { name: 'Cetak kartu member' }).click()

  await expect(page).toHaveURL(/\/print\/struk\/kartu\/\d+/)
  await expect(page.locator('.print-sheet')).toContainText('MEMBER CARD')
  await page.getByRole('button', { name: 'Kembali' }).click()
  await expect(page).toHaveURL(/\/kasir\/member/)
})

test('FR-LEV-02 the MO approves an instructor leave request', async ({ page }) => {
  // The instructor asks for leave through the API, three or more days ahead,
  // on the first session that has no request yet
  const detail = `Seminar ${Date.now() % 100_000}`
  const api = await request.newContext({ baseURL: API })
  const signIn = await api.post('login', {
    data: INSTRUKTUR,
    headers: { Accept: 'application/json' },
  })
  const { token, user } = (await signIn.json()).data
  const auth = { Accept: 'application/json', Authorization: `Bearer ${token}` }
  const sessions = (
    await (
      await api.get(`jadwalHarian?id_instruktur=${user.id_instruktur}`, { headers: auth })
    ).json()
  ).data as { id_jadwal_harian: number; hari: string }[]
  const inThreeDays = new Date(Date.now() + 3 * 86_400_000).toLocaleDateString('sv-SE', {
    timeZone: 'Asia/Jakarta',
  })
  let asked = false
  for (const session of sessions.filter((s) => s.hari >= inThreeDays)) {
    const ask = await api.post('izin', {
      headers: auth,
      data: { id_jadwal_harian: session.id_jadwal_harian, detail_izin: detail },
    })
    if (ask.status() === 201) {
      asked = true
      break
    }
  }
  expect(asked, 'a session left to ask leave for').toBe(true)
  await api.dispose()

  await login(page, 'mo', 'mo123')
  await page.goto('/mo/izin')
  const item = page.getByRole('listitem').filter({ hasText: detail })
  await item.getByRole('button', { name: 'Liburkan kelas' }).click()
  await page.getByRole('button', { name: 'Ya, liburkan' }).click()
  await expect(toast(page, /Izin dikonfirmasi/)).toBeVisible()

  // FR-NOT-01: the instructor reads the decision in the app
  await login(page, INSTRUKTUR.username, INSTRUKTUR.password)
  await page.getByRole('link', { name: /Pemberitahuan, \d+ belum dibaca/ }).click()
  await expect(page.getByRole('heading', { name: 'Izin disetujui' }).first()).toBeVisible()
  await expect(page.getByRole('link', { name: 'Pemberitahuan', exact: true })).toBeVisible()
})

test('FR-RPT-01 the MO reads the yearly revenue report and prints it', async ({ page }) => {
  await login(page, 'mo', 'mo123')
  await page.goto('/mo/laporan/pendapatan')
  // On screen first, for this year; printing is a separate step
  await expect(page.getByRole('row', { name: /^TOTAL/ })).toBeVisible()
  await page.getByRole('button', { name: 'Cetak laporan' }).click()

  await expect(page).toHaveURL(/\/print\/laporan\/pendapatan\?tahun=\d{4}/)
  await expect(page.locator('.print-sheet')).toContainText('LAPORAN PENDAPATAN')
  await expect(page.locator('.total-row')).toContainText('TOTAL')
})
