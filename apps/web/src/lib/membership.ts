import type { JadwalHarian, Member, Paket } from '@/api/types'

/** Whether the membership covers a date, as the API checks before a booking */
export const aktifPada = (p: Pick<Member, 'status' | 'masa_aktif'>, hari: string) =>
  p.status === 1 && (p.masa_aktif ?? '') >= hari

/**
 * The package that pays for a class, chosen as the API does: one for the
 * class that is still valid that day, the one that ends first. Without one,
 * the regular balance pays.
 */
export const paketUntuk = (
  p: { paket?: Paket[] } | null | undefined,
  s: Pick<JadwalHarian, 'id_kelas' | 'hari'>,
) =>
  p?.paket?.find(
    (k) =>
      k.id_kelas === s.id_kelas && k.jumlah_deposit_paket > 0 && (k.berlaku_sampai ?? '') >= s.hari,
  )
