const longDate = new Intl.DateTimeFormat('id-ID', {
  weekday: 'long',
  day: 'numeric',
  month: 'long',
  year: 'numeric',
})

/** "Senin, 14 Desember 2026" */
export const tanggalPanjang = (d = new Date()) => longDate.format(d)

/** The current time as "HH:MM", to compare with the API's times */
export function jamSekarang(d = new Date()): string {
  const p = (n: number) => String(n).padStart(2, '0')
  return `${p(d.getHours())}:${p(d.getMinutes())}`
}

const weekdayShort = new Intl.DateTimeFormat('id-ID', { weekday: 'short' })

/** "2026-12-15" -> { hari: "Sel", tanggal: "15" } for compact date pickers */
export function hariPendek(value: string): { hari: string; tanggal: string } {
  const [y, m, d] = value.split('-').map(Number)
  const date = new Date(y ?? 1970, (m ?? 1) - 1, d ?? 1)
  return { hari: weekdayShort.format(date), tanggal: String(date.getDate()) }
}
