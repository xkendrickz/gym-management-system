// Types of the API, from the contract that the API generates
// (contracts/openapi.json). Run `npm run gen:api` after the contract
// changes; CI fails when src/api/schema.d.ts is out of date.
import type { components, operations } from './schema'

type Schemas = components['schemas']

/** The body of a JSON 200/201 answer of an operation. */
type Body<Op extends keyof operations> = operations[Op]['responses'] extends infer R
  ? R extends { 200: { content: { 'application/json': infer B } } }
    ? B
    : R extends { 201: { content: { 'application/json': infer B } } }
      ? B
      : never
  : never

/** The `data` of an operation's answer. */
export type Data<Op extends keyof operations> =
  NonNullable<Body<Op>> extends { data: infer D } ? D : never

/** The `meta` of an operation's answer. */
export type Meta<Op extends keyof operations> =
  NonNullable<Body<Op>> extends { meta: infer M } ? M : never

/** One row of a list operation. */
export type Row<Op extends keyof operations> = Data<Op> extends (infer R)[] ? R : never

/** Every answer: {message, data, meta?} (DPPL 5.1). */
export interface Envelope<T, M = unknown> {
  message: string
  data: T
  meta?: M
}

export interface PageMeta {
  page: number
  per_page: number
  total: number
  last_page: number
}

/** An error answer: a message, and field errors on a 422. */
export interface ApiErrorBody {
  message?: string
  errors?: Record<string, string[]>
}

export type Pegawai = Schemas['PegawaiResource']
export type Instruktur = Schemas['InstrukturResource']
export type Kelas = Schemas['KelasResource']
export type Member = Schemas['MemberResource']
export type Paket = Schemas['PaketResource']
export type JadwalUmum = Schemas['JadwalUmumResource']
export type JadwalHarian = Schemas['JadwalHarianResource']
export type BookingGym = Schemas['BookingGymResource']
export type BookingKelas = Schemas['BookingKelasResource']
export type Izin = Schemas['IzinResource']
export type Pembatalan = Schemas['PembatalanResource']
export type PresensiGym = Schemas['PresensiGymResource']
export type PresensiKelas = Schemas['PresensiKelasResource']
export type PesertaKelas = Schemas['PesertaKelasResource']
export type StrukKelas = Schemas['StrukKelasResource']
export type Aktivasi = Schemas['AktivasiResource']
export type DepositReguler = Schemas['DepositRegulerResource']
export type DepositKelas = Schemas['DepositKelasResource']

export type SessionStatus = Schemas['SessionStatus']
export type ClassBookingStatus = Schemas['ClassBookingStatus']
export type GymBookingStatus = Schemas['GymBookingStatus']
export type LeaveStatus = Schemas['LeaveStatus']
export type VoidStatus = Schemas['VoidStatus']
export type TransactionType = Schemas['TransactionType']
export type StaffRole = Schemas['StaffRole']

export type Transaksi = Row<'transaksi.index'>
export type LoginResult = Data<'login'>
export type ProfileMember = Data<'me.member'>
export type ProfileInstruktur = Data<'me.instruktur'>
export type GymSlot = Row<'bookingGym.slots'>
export type JadwalPublik = Row<'jadwalUmum.publik'>
export type HistoryTransaksi = Row<'me.transaksi'>
export type HistoryPresensi = Row<'me.presensi'>
export type HistoryInstruktur = Row<'me.riwayat'>
export type Expiring = Data<'expiring'>
export type SesiInstruktur = Row<'presensiInstruktur.index'>
