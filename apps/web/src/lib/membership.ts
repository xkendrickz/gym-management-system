import type { Member } from '@/api/types'

/** Whether the membership covers a date, as the API checks before a booking */
export const aktifPada = (p: Pick<Member, 'status' | 'masa_aktif'>, hari: string) =>
  p.status === 1 && (p.masa_aktif ?? '') >= hari
