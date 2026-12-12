import { describe, it, expect } from 'vitest'
import { escapeHtml, jam, rupiah, tanggal } from '@/lib/format'

describe('NFR-USE-01 display formats', () => {
  it('prints money as Rp with dots', () => {
    expect(rupiah(3000000)).toBe('Rp 3.000.000')
    expect(rupiah('3000000.00')).toBe('Rp 3.000.000')
    expect(rupiah(null)).toBe('—')
  })

  it('prints dates as dd/mm/yyyy and times as HH:mm', () => {
    expect(tanggal('2026-12-14')).toBe('14/12/2026')
    expect(tanggal('2026-12-14 09:30:00')).toBe('14/12/2026')
    expect(tanggal('14/12/2026 09:30')).toBe('14/12/2026 09:30')
    expect(jam('08:00:00')).toBe('08:00')
  })
})

describe('QA-14 print windows', () => {
  it('escapes markup in names', () => {
    expect(escapeHtml('<i>Ital</i><img src=x>')).toBe('&lt;i&gt;Ital&lt;/i&gt;&lt;img src=x&gt;')
  })
})
