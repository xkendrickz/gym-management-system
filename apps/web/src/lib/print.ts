// What the print pages show: receipts and the member card for the kasir,
// monthly and yearly reports for the MO. Each loader fetches one record or
// report and returns plain text; Vue escapes it when the page renders.
import { laporan, member as memberApi, presensiGym, presensiKelas, transaksi } from '@/api'
import { rupiah, tanggal } from '@/lib/format'

export const GYM_NAME = 'Gym Management System'
export const GYM_ADDRESS = 'Jl. Qlipoth Tree No. 5, Yogyakarta'

/** A receipt or card: a badge, an optional number and date, and label/value rows. */
export interface Receipt {
  title: string
  badge: string
  noStruk?: string
  tanggal?: string
  rows: [label: string, value: string][]
}

const text = (value: unknown) =>
  value === null || value === undefined || value === '' ? '—' : String(value)
const member = (d: { member_id?: string | null; nama_member?: string | null }) =>
  `${text(d.member_id)} / ${text(d.nama_member)}`
/** A voided transaction's receipt says so, whenever it is printed */
const batal = (d: { dibatalkan_pada: string | null }): [string, string][] =>
  d.dibatalkan_pada ? [['Status', `DIBATALKAN ${tanggal(d.dibatalkan_pada)}`]] : []
const kasir = (d: { id_pegawai?: number | null; nama_pegawai?: string | null }) =>
  `P${text(d.id_pegawai)} / ${text(d.nama_pegawai)}`

export const RECEIPTS = {
  gym: async (id: string): Promise<Receipt> => {
    const d = await presensiGym.get(id)
    return {
      title: 'Struk Presensi Gym',
      badge: 'STRUK PRESENSI GYM',
      noStruk: text(d.no_struk),
      tanggal: tanggal(d.tanggal),
      rows: [
        ['Member', member(d)],
        ['Slot Waktu', String(d.slot_waktu ?? '').slice(0, 5) || '—'],
      ],
    }
  },
  // FR-ATT-03: the values stored when attendance was marked
  kelas: async (id: string): Promise<Receipt> => {
    const d = await presensiKelas.struk(id)
    const reguler = String(d.jenis).toLowerCase() === 'reguler'
    return {
      title: 'Struk Presensi Kelas',
      badge: 'STRUK PRESENSI KELAS',
      noStruk: text(d.no_struk),
      tanggal: tanggal(d.tanggal),
      rows: [
        ['Member', member(d)],
        ['Kelas', text(d.nama_kelas)],
        ['Instruktur', text(d.nama_instruktur)],
        ...(reguler
          ? ([
              ['Tarif', rupiah(d.tarif)],
              ['Sisa Deposit', rupiah(d.sisa_deposit_reguler)],
            ] as [string, string][])
          : ([
              ['Sisa Deposit Paket', `${text(d.sisa_deposit_paket)} sesi`],
              ['Berlaku Sampai', tanggal(d.berlaku_sampai)],
            ] as [string, string][])),
      ],
    }
  },
  aktivasi: async (id: string): Promise<Receipt> => {
    const d = await transaksi.getAktivasi(id)
    return {
      title: 'Struk Aktivasi',
      badge: 'STRUK AKTIVASI',
      noStruk: text(d.no_struk),
      tanggal: tanggal(d.tanggal_aktivasi),
      rows: [
        ...batal(d),
        ['Member', member(d)],
        ['Biaya Aktivasi', rupiah(d.harga)],
        ['Masa Aktif Hingga', tanggal(d.masa_aktif)],
        ['Kasir', kasir(d)],
      ],
    }
  },
  depositKelas: async (id: string): Promise<Receipt> => {
    const d = await transaksi.getDepositKelas(id)
    return {
      title: 'Struk Deposit Kelas',
      badge: 'STRUK DEPOSIT KELAS',
      noStruk: text(d.no_struk),
      tanggal: tanggal(d.tanggal),
      rows: [
        ...batal(d),
        ['Member', member(d)],
        ['Kelas', text(d.nama_kelas)],
        ['Deposit', rupiah(d.harga)],
        ['Total Sesi', `${text(d.jumlah_deposit_paket)} sesi`],
        ['Berlaku Sampai', tanggal(d.berlaku_sampai)],
        ['Kasir', kasir(d)],
      ],
    }
  },
  depositReguler: async (id: string): Promise<Receipt> => {
    const d = await transaksi.getDepositReguler(id)
    return {
      title: 'Struk Deposit Reguler',
      badge: 'STRUK DEPOSIT REGULER',
      noStruk: text(d.no_struk),
      tanggal: tanggal(d.tanggal),
      rows: [
        ...batal(d),
        ['Member', member(d)],
        ['Deposit', rupiah(d.deposit)],
        ['Bonus Deposit', rupiah(d.bonus)],
        ['Sisa Deposit Sebelumnya', rupiah(d.sisa_deposit_sebelum)],
        ['Total Deposit', rupiah(d.total_deposit_reguler)],
        ['Kasir', kasir(d)],
      ],
    }
  },
  // FR-MEM-03: the member card
  kartu: async (id: string): Promise<Receipt> => {
    const d = await memberApi.get(id)
    return {
      title: 'Member Card',
      badge: 'MEMBER CARD',
      rows: [
        ['Member ID', text(d.member_id)],
        ['Nama', text(d.nama_member)],
        ['Alamat', text(d.alamat)],
        ['Telepon', text(d.telepon)],
      ],
    }
  },
} satisfies Record<string, (id: string) => Promise<Receipt>>

export type ReceiptType = keyof typeof RECEIPTS

export const isReceiptType = (type: string): type is ReceiptType => type in RECEIPTS

/** A report: a table with an optional total row. */
export interface Report {
  title: string
  subtitle: string
  headers: string[]
  rows: string[][]
  totals?: string[]
}

export interface ReportPeriod {
  bulan?: string
  tahun: string
}

export const REPORTS = {
  gym: async (p: ReportPeriod): Promise<Report> => {
    const { data, meta } = await laporan.aktivitasGym(p.bulan ?? '', p.tahun)
    return {
      title: `LAPORAN AKTIVITAS GYM — ${meta.bulan} ${meta.tahun}`,
      subtitle: `Tanggal cetak: ${meta.tanggal}`,
      headers: ['Tanggal', 'Jumlah Member'],
      rows: data.map((i) => [i.tanggal, String(i.jumlah_member)]),
      totals: ['TOTAL', String(meta.total)],
    }
  },
  kelas: async (p: ReportPeriod): Promise<Report> => {
    const { data, meta } = await laporan.aktivitasKelas(p.bulan ?? '', p.tahun)
    return {
      title: `LAPORAN AKTIVITAS KELAS — ${meta.bulan} ${meta.tahun}`,
      subtitle: `Tanggal cetak: ${meta.tanggal}`,
      headers: ['Kelas', 'Instruktur', 'Jumlah Peserta', 'Jumlah Libur'],
      rows: data.map((i) => [
        i.nama_kelas,
        i.nama_instruktur ?? '—',
        String(i.total_peserta),
        String(i.total_libur),
      ]),
    }
  },
  kinerja: async (p: ReportPeriod): Promise<Report> => {
    const { data, meta } = await laporan.kinerjaInstruktur(p.bulan ?? '', p.tahun)
    return {
      title: `LAPORAN KINERJA INSTRUKTUR — ${meta.bulan} ${meta.tahun}`,
      subtitle: `Tanggal cetak: ${meta.tanggal}`,
      headers: ['Nama', 'Jumlah Hadir', 'Jumlah Libur', 'Waktu Terlambat (menit)'],
      rows: data.map((i) => [
        i.nama_instruktur,
        String(i.jumlah_hadir),
        String(i.jumlah_libur),
        String(i.waktu_terlambat),
      ]),
    }
  },
  pendapatan: async (p: ReportPeriod): Promise<Report> => {
    const { data, meta } = await laporan.pendapatan(p.tahun)
    return {
      title: `LAPORAN PENDAPATAN — ${meta.tahun}`,
      subtitle: `Tanggal cetak: ${meta.tanggal}`,
      headers: ['Bulan', 'Aktivasi', 'Deposit', 'Total'],
      rows: data.map((i) => [
        i.nama_bulan,
        rupiah(i.total_aktivasi),
        rupiah(i.total_deposit),
        rupiah(i.total_bulanan),
      ]),
      totals: ['TOTAL', rupiah(meta.total_tahunan)],
    }
  },
} satisfies Record<string, (p: ReportPeriod) => Promise<Report>>

export type ReportType = keyof typeof REPORTS

export const isReportType = (type: string): type is ReportType => type in REPORTS
