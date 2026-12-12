// Display formats from NFR-USE-01: Rp 3.000.000, dd/mm/yyyy, 08:00.

const rupiahFormat = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 })

/** 3000000 or "3000000.00" -> "Rp 3.000.000" */
export function rupiah(value: number | string | null | undefined): string {
  if (value === null || value === undefined || value === '') return '—'
  const n = typeof value === 'number' ? value : Number(value)
  return Number.isFinite(n) ? `Rp ${rupiahFormat.format(n)}` : String(value)
}

/** "2026-12-14" or "2026-12-14 09:30:00" -> "14/12/2026"; other text is kept */
export function tanggal(value: string | null | undefined): string {
  if (!value) return '—'
  const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(value)
  return m ? `${m[3]}/${m[2]}/${m[1]}` : value
}

/** "08:00:00" -> "08:00" */
export function jam(value: string | null | undefined): string {
  if (!value) return '—'
  const m = /(\d{2}):(\d{2})/.exec(value)
  return m ? `${m[1]}:${m[2]}` : value
}

/** Escape text before it goes into HTML written by hand (print windows). */
export function escapeHtml(value: unknown): string {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;')
}
