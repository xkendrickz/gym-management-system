import type { ProfileMember } from '@/api/types'

/** Whether the membership covers a date, as the API checks before a booking */
export const aktifPada = (p: ProfileMember, hari: string) =>
  p.status === 1 && (p.masa_aktif ?? '') >= hari
