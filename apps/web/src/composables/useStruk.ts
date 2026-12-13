import type { Aktivasi, DepositKelas, DepositReguler, PresensiGym, StrukKelas } from '@/api/types'
import { escapeHtml as e, rupiah, tanggal } from '@/lib/format'

// Every value from the API goes through e() (or rp/tgl, which escape too),
// so a name cannot inject markup into the print window (QA-14).
const rp = (v: unknown) => e(rupiah(v as number))
const tgl = (v: unknown) => e(tanggal(v as string))

const STRUK_CSS = `
    body { font-family: 'Segoe UI', sans-serif; display: flex; justify-content: center; padding: 40px; background: #f5f5f5; }
    .card { background: white; border-radius: 12px; padding: 24px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
    .header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px; }
    .gym-name { font-size: 20px; font-weight: 800; color: #f97316; margin: 0 0 2px; }
    .address { font-size: 11px; color: #9ca3af; margin: 0; }
    .no-struk { font-size: 12px; color: #6b7280; text-align: right; }
    .divider { border: none; border-top: 1px solid #e5e7eb; margin: 12px 0; }
    .label { font-size: 10px; color: #9ca3af; text-transform: uppercase; letter-spacing: 0.05em; }
    .value { font-size: 13px; color: #111; font-weight: 500; margin-bottom: 8px; }
    .badge { display: inline-block; background: #f97316; color: white; font-size: 10px; padding: 2px 10px; border-radius: 99px; font-weight: 600; margin-bottom: 12px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #e5e7eb; padding: 8px 12px; font-size: 13px; }
    th { background: #f9fafb; font-weight: 600; }
    .total-row td { font-weight: 700; background: #fff7ed; }
`

function openPopup(title: string, body: string) {
  const popup = window.open('', '_blank')
  if (!popup) return
  popup.document.write(
    `<html><head><title>${e(title)}</title><style>${STRUK_CSS}</style></head><body>${body}</body></html>`,
  )
  popup.document.close()
  popup.focus()
  popup.print()
  popup.close()
}

const GYM_HEADER = `
    <p class="gym-name">Gym Management System</p>
    <p class="address">Jl. Qlipoth Tree No. 5, Yogyakarta</p>
`

/** The record each receipt prints, as the API returns it. */
interface StrukData {
  gym: PresensiGym
  kelas: StrukKelas
  aktivasi: Aktivasi
  depositKelas: DepositKelas
  depositReguler: DepositReguler
}

type StrukType = keyof StrukData

const STRUK: { [K in StrukType]: { title: string; body: (data: StrukData[K]) => string } } = {
  gym: {
    title: 'Struk Presensi Gym',
    body: (data) => `
                    <div class="card" style="width:320px">
                        ${GYM_HEADER}
                        <span class="badge">STRUK PRESENSI GYM</span>
                        <hr class="divider">
                        <p class="label">No Struk</p><p class="value">${e(data.no_struk)}</p>
                        <p class="label">Tanggal</p><p class="value">${tgl(data.tanggal)}</p>
                        <p class="label">Member</p><p class="value">${e(data.member_id)} / ${e(data.nama_member)}</p>
                        <p class="label">Slot Waktu</p><p class="value">${e(String(data.slot_waktu ?? '').slice(0, 5))}</p>
                    </div>`,
  },
  kelas: {
    title: 'Struk Presensi Kelas',
    body: (data) => `
                    <div class="card" style="width:320px">
                        ${GYM_HEADER}
                        <span class="badge">STRUK PRESENSI KELAS</span>
                        <hr class="divider">
                        <p class="label">No Struk</p><p class="value">${e(data.no_struk)}</p>
                        <p class="label">Tanggal</p><p class="value">${tgl(data.tanggal)}</p>
                        <p class="label">Member</p><p class="value">${e(data.member_id)} / ${e(data.nama_member)}</p>
                        <p class="label">Kelas</p><p class="value">${e(data.nama_kelas)}</p>
                        <p class="label">Instruktur</p><p class="value">${e(data.nama_instruktur)}</p>
                        ${
                          String(data.jenis).toLowerCase() === 'reguler'
                            ? `<p class="label">Tarif</p><p class="value">${rp(data.tarif)}</p>
                               <p class="label">Sisa Deposit</p><p class="value">${rp(data.sisa_deposit_reguler)}</p>`
                            : `<p class="label">Sisa Deposit Paket</p><p class="value">${e(data.sisa_deposit_paket)} sesi</p>
                               <p class="label">Berlaku Sampai</p><p class="value">${tgl(data.berlaku_sampai)}</p>`
                        }
                    </div>`,
  },
  aktivasi: {
    title: 'Struk Aktivasi',
    body: (data) => `
                    <div class="card" style="width:380px">
                        <div class="header">
                            <div>${GYM_HEADER}</div>
                            <div class="no-struk">No: ${e(data.no_struk)}<br>${tgl(data.tanggal_aktivasi)}</div>
                        </div>
                        <span class="badge">STRUK AKTIVASI</span>
                        <hr class="divider">
                        <p class="label">Member</p><p class="value">${e(data.member_id)} / ${e(data.nama_member)}</p>
                        <p class="label">Biaya Aktivasi</p><p class="value">${rp(data.harga)}</p>
                        <p class="label">Masa Aktif Hingga</p><p class="value">${tgl(data.masa_aktif)}</p>
                        <p class="label">Kasir</p><p class="value">P${e(data.id_pegawai)} / ${e(data.nama_pegawai)}</p>
                    </div>`,
  },
  depositKelas: {
    title: 'Struk Deposit Kelas',
    body: (data) => `
                    <div class="card" style="width:380px">
                        <div class="header">
                            <div>${GYM_HEADER}</div>
                            <div class="no-struk">No: ${e(data.no_struk)}<br>${tgl(data.tanggal)}</div>
                        </div>
                        <span class="badge">STRUK DEPOSIT KELAS</span>
                        <hr class="divider">
                        <p class="label">Member</p><p class="value">${e(data.member_id)} / ${e(data.nama_member)}</p>
                        <p class="label">Kelas</p><p class="value">${e(data.nama_kelas)}</p>
                        <p class="label">Deposit</p><p class="value">${rp(data.harga)}</p>
                        <p class="label">Total Sesi</p><p class="value">${e(data.jumlah_deposit_paket)} sesi</p>
                        <p class="label">Berlaku Sampai</p><p class="value">${tgl(data.berlaku_sampai)}</p>
                        <p class="label">Kasir</p><p class="value">P${e(data.id_pegawai)} / ${e(data.nama_pegawai)}</p>
                    </div>`,
  },
  depositReguler: {
    title: 'Struk Deposit Reguler',
    body: (data) => `
                    <div class="card" style="width:380px">
                        <div class="header">
                            <div>${GYM_HEADER}</div>
                            <div class="no-struk">No: ${e(data.no_struk)}<br>${tgl(data.tanggal)}</div>
                        </div>
                        <span class="badge">STRUK DEPOSIT REGULER</span>
                        <hr class="divider">
                        <p class="label">Member</p><p class="value">${e(data.member_id)} / ${e(data.nama_member)}</p>
                        <p class="label">Deposit</p><p class="value">${rp(data.deposit)}</p>
                        <p class="label">Bonus Deposit</p><p class="value">${rp(data.bonus)}</p>
                        <p class="label">Sisa Deposit Sebelumnya</p><p class="value">${rp(data.sisa_deposit_sebelum)}</p>
                        <p class="label">Total Deposit</p><p class="value">${rp(data.total_deposit_reguler)}</p>
                        <p class="label">Kasir</p><p class="value">P${e(data.id_pegawai)} / ${e(data.nama_pegawai)}</p>
                    </div>`,
  },
}

export function useStruk() {
  function printStruk<K extends StrukType>(type: K, data: StrukData[K]) {
    const struk = STRUK[type]
    openPopup(struk.title, struk.body(data))
  }

  function printLaporan(
    title: string,
    subtitle: string,
    headers: string[],
    rows: string[][],
    totals?: string[],
  ) {
    const headerRow = headers.map((h) => `<th>${e(h)}</th>`).join('')
    const dataRows = rows
      .map((r) => `<tr>${r.map((c) => `<td>${e(c)}</td>`).join('')}</tr>`)
      .join('')
    const totalRow = totals
      ? `<tr class="total-row">${totals.map((t, i) => `<td${i === 0 ? ` colspan="${headers.length - totals.length + 1}" style="text-align:right"` : ''}>${e(t)}</td>`).join('')}</tr>`
      : ''

    openPopup(
      title,
      `
            <div class="card" style="width:650px">
                ${GYM_HEADER}
                <h3 style="font-size:14px;text-decoration:underline;margin:16px 0 8px;">${e(subtitle)}</h3>
                <table>
                    <tr>${headerRow}</tr>
                    ${dataRows}
                    ${totalRow}
                </table>
            </div>`,
    )
  }

  return { printStruk, printLaporan }
}
