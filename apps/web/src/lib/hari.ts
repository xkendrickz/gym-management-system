// Weekdays as the API stores them (jadwal_umum.hari) with their Indonesian names
export const HARI = [
  { value: 'monday', title: 'Senin' },
  { value: 'tuesday', title: 'Selasa' },
  { value: 'wednesday', title: 'Rabu' },
  { value: 'thursday', title: 'Kamis' },
  { value: 'friday', title: 'Jumat' },
  { value: 'saturday', title: 'Sabtu' },
  { value: 'sunday', title: 'Minggu' },
]

export const namaHari = (hari: string) => HARI.find((h) => h.value === hari)?.title ?? hari
export const urutanHari = (hari: string) => HARI.findIndex((h) => h.value === hari)
