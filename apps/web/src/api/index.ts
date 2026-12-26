// The API by resource. Screens call these instead of building URLs; each
// function's types come from the contract (src/api/schema.d.ts).
import { get, page, report, send, type FormOf, type Input, type Query } from './client'
import type { operations } from './schema'
import type { Data, Meta, Row } from './types'

type Id = number | string

/** List, read, create, update and delete for a staff-managed resource. */
function crud<
  Index extends keyof operations,
  Show extends keyof operations,
  Store extends keyof operations,
  Update extends keyof operations,
>(base: string, _ops: { index: Index; show: Show; store: Store; update: Update }) {
  return {
    list: (params?: Query) => page<Row<Index>>(base, params),
    /** Up to 100 rows, for pickers */
    all: (params?: Query) => get<Data<Index>>(base, { per_page: 100, ...params }),
    get: (id: Id) => get<Data<Show>>(`${base}/${id}`),
    create: (body: FormOf<Input<Store>>) => send<Data<Store>>('post', base, body),
    update: (id: Id, body: FormOf<Input<Update>>) =>
      send<Data<Update>>('put', `${base}/${id}`, body),
    remove: (id: Id) => send<null>('delete', `${base}/${id}`),
  }
}

export const auth = {
  login: (username: string, password: string) =>
    send<Data<'login'>>('post', '/login', { username, password }),
  logout: () => send<null>('post', '/logout'),
}

// ── Admin ──
export const pegawai = crud('/pegawai', {
  index: 'pegawai.index',
  show: 'pegawai.show',
  store: 'pegawai.store',
  update: 'pegawai.update',
})
export const instruktur = crud('/instruktur', {
  index: 'instruktur.index',
  show: 'instruktur.show',
  store: 'instruktur.store',
  update: 'instruktur.update',
})
export const kelas = crud('/kelas', {
  index: 'kelas.index',
  show: 'kelas.show',
  store: 'kelas.store',
  update: 'kelas.update',
})

// ── Kasir ──
export const member = {
  ...crud('/member', {
    index: 'member.index',
    show: 'member.show',
    store: 'member.store',
    update: 'member.update',
  }),
  /** Bookings from today on */
  booking: (id: Id) => get<Data<'member.booking'>>(`/member/${id}/booking`),
  expiring: (days: number) => get<Data<'expiring'>>('/expiring', { days }),
  expireNow: () => send<Data<'member.expire'>>('post', '/member/expire'),
}

export const transaksi = {
  /** A day's transactions, with the day's totals in meta */
  list: (params?: Query) =>
    page<Row<'transaksi.index'>, Meta<'transaksi.index'>>('/transaksi', params),
  aktivasi: (body: FormOf<Input<'aktivasi.store'>>) =>
    send<Data<'aktivasi.store'>>('post', '/aktivasi', body),
  depositReguler: (body: FormOf<Input<'depositReguler.store'>>) =>
    send<Data<'depositReguler.store'>>('post', '/depositReguler', body),
  depositKelas: (body: FormOf<Input<'depositKelas.store'>>) =>
    send<Data<'depositKelas.store'>>('post', '/depositKelas', body),
  getAktivasi: (id: Id) => get<Data<'aktivasi.show'>>(`/aktivasi/${id}`),
  getDepositReguler: (id: Id) => get<Data<'depositReguler.show'>>(`/depositReguler/${id}`),
  getDepositKelas: (id: Id) => get<Data<'depositKelas.show'>>(`/depositKelas/${id}`),
}

/** Voiding a transaction: the kasir asks, the MO decides */
export const pembatalan = {
  list: (params?: Query) => page<Row<'pembatalan.index'>>('/pembatalan', params),
  ajukan: (body: FormOf<Input<'pembatalan.store'>>) =>
    send<Data<'pembatalan.store'>>('post', '/pembatalan', body),
  putuskan: (id: Id, body: FormOf<Input<'pembatalan.update'>>) =>
    send<Data<'pembatalan.update'>>('put', `/pembatalan/${id}`, body),
}

export const presensiGym = {
  list: (params?: Query) => page<Row<'presensiGym.index'>>('/presensiGym', params),
  get: (id: Id) => get<Data<'presensiGym.show'>>(`/presensiGym/${id}`),
  /** Check in the booking; answers the new attendance record */
  mark: (idBooking: Id) => send<Data<'presensiGym.update'>>('put', `/presensiGym/${idBooking}`),
}

export const presensiKelas = {
  list: (params?: Query) => page<Row<'presensiKelas.index'>>('/presensiKelas', params),
  struk: (id: Id) => get<Data<'presensiKelas.struk'>>(`/presensiKelas/${id}/struk`),
  /** The instructor, or the MO for one they missed, marks a booking present */
  mark: (idBooking: Id) => send<null>('put', `/presensiKelas/${idBooking}`),
}

// ── Manajer Operasional ──
export const jadwalUmum = {
  ...crud('/jadwalUmum', {
    index: 'jadwalUmum.index',
    show: 'jadwalUmum.show',
    store: 'jadwalUmum.store',
    update: 'jadwalUmum.update',
  }),
  publik: () => get<Data<'jadwalUmum.publik'>>('/jadwalUmum/publik'),
}

export const jadwalHarian = {
  list: (params?: Query) => get<Data<'jadwalHarian.index'>>('/jadwalHarian', params),
  get: (id: Id) => get<Data<'jadwalHarian.show'>>(`/jadwalHarian/${id}`),
  /** Who booked it, with phone numbers, for the MO and the kasir */
  peserta: (id: Id) => get<Data<'jadwalHarian.peserta'>>(`/jadwalHarian/${id}/peserta`),
  update: (id: Id, body: FormOf<Input<'jadwalHarian.update'>>) =>
    send<Data<'jadwalHarian.update'>>('put', `/jadwalHarian/${id}`, body),
  /** Generate next week's sessions from the weekly schedule */
  generate: () => send<Data<'jadwalHarian.store'>>('post', '/jadwalHarian'),
}

export const izin = {
  list: (params?: Query) => page<Row<'izin.index'>>('/izin', params),
  ajukan: (body: FormOf<Input<'izin.store'>>) => send<Data<'izin.store'>>('post', '/izin', body),
  putuskan: (id: Id, body: FormOf<Input<'izin.update'>>) =>
    send<Data<'izin.update'>>('put', `/izin/${id}`, body),
}

export const presensiInstruktur = {
  /** The classes of a day (?tanggal=), or with ?terlewat=1 the last days' that miss attendance */
  list: (params?: Query) => get<Data<'presensiInstruktur.index'>>('/presensiInstruktur', params),
  mulai: (idJadwalHarian: Id) =>
    send<Data<'presensiInstruktur.mulai'>>('post', `/presensiInstruktur/${idJadwalHarian}/mulai`),
  selesai: (idJadwalHarian: Id) =>
    send<Data<'presensiInstruktur.selesai'>>(
      'post',
      `/presensiInstruktur/${idJadwalHarian}/selesai`,
    ),
  catat: (body: FormOf<Input<'presensiInstruktur.store'>>) =>
    send<Data<'presensiInstruktur.store'>>('post', '/presensiInstruktur', body),
  /** Correct the recorded times, on the class day or the day they were recorded */
  koreksi: (idJadwalHarian: Id, body: FormOf<Input<'presensiInstruktur.update'>>) =>
    send<Data<'presensiInstruktur.update'>>('put', `/presensiInstruktur/${idJadwalHarian}`, body),
}

export const laporan = {
  aktivitasGym: (bulan: Id, tahun: Id) =>
    report<'laporanAktivitasGym'>(`/laporanAktivitasGym/${bulan}/${tahun}`),
  aktivitasKelas: (bulan: Id, tahun: Id) =>
    report<'laporanAktivitasKelas'>(`/laporanAktivitasKelas/${bulan}/${tahun}`),
  kinerjaInstruktur: (bulan: Id, tahun: Id) =>
    report<'laporanKinerjaInstruktur'>(`/laporanKinerjaInstruktur/${bulan}/${tahun}`),
  pendapatan: (tahun: Id) => report<'laporanPendapatan'>(`/laporanPendapatan/${tahun}`),
  /** Months and years that have data (FR-RPT-05) */
  periode: (
    op: 'dropdownAktivitasGym' | 'dropdownAktivitasKelas' | 'dropdownPendapatan',
  ): Promise<Partial<Data<'dropdownAktivitasGym'> & Data<'dropdownPendapatan'>>> => get(`/${op}`),
}

// ── Member and instructor: their own records, read from the token ──
export const me = {
  member: () => get<Data<'me.member'>>('/me/member'),
  bookingGym: () => get<Data<'me.bookingGym'>>('/me/bookingGym'),
  bookingKelas: () => get<Data<'me.bookingKelas'>>('/me/bookingKelas'),
  presensi: (params?: Query) => page<Row<'me.presensi'>>('/me/presensi', params),
  transaksi: (params?: Query) => page<Row<'me.transaksi'>>('/me/transaksi', params),
  instruktur: () => get<Data<'me.instruktur'>>('/me/instruktur'),
  /** The sessions they teach or asked leave for, this week */
  jadwal: () => get<Data<'me.jadwal'>>('/me/jadwal'),
  peserta: () => get<Data<'me.peserta'>>('/me/peserta'),
  riwayat: (params?: Query) => page<Row<'me.riwayat'>>('/me/riwayat', params),
}

/** Notices for the signed-in member or instructor (FR-NOT-01) */
export const notifikasi = {
  list: (params?: Query) =>
    page<Row<'me.notifikasi'>, Meta<'me.notifikasi'>>('/me/notifikasi', params),
  baca: () => send<null>('put', '/me/notifikasi/baca'),
}

export const booking = {
  gymSlots: (tanggal: string) => get<Data<'bookingGym.slots'>>('/bookingGym/slots', { tanggal }),
  bookGym: (body: FormOf<Input<'bookingGym.store'>>) =>
    send<Data<'bookingGym.store'>>('post', '/bookingGym', body),
  cancelGym: (id: Id) => send<Data<'bookingGym.destroy'>>('delete', `/bookingGym/${id}`),
  /** The kasir names the member; a member books for themselves */
  bookKelas: (idJadwalHarian: number, idMember?: number) =>
    send<Data<'bookingKelas.store'>>('post', '/bookingKelas', {
      id_jadwal_harian: idJadwalHarian,
      ...(idMember ? { id_member: idMember } : {}),
    }),
  cancelKelas: (id: Id) => send<null>('delete', `/bookingKelas/${id}`),
}
