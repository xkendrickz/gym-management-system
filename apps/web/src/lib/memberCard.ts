import { escapeHtml } from '@/lib/format'

export interface MemberCardData {
  member_id?: string | null
  nama_member?: string | null
  alamat?: string | null
  telepon?: string | null
}

/** The printable member card (FR-MEM-03). Every value is escaped. */
export function memberCardHtml(item: MemberCardData): string {
  const e = (value: unknown) => escapeHtml(value ?? '—')
  return `
      <html><head><title>Member Card</title>
      <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f5f5f5; display: flex; justify-content: center; padding: 40px; }
        .card { width: 320px; background: white; border-radius: 12px; padding: 24px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
        .gym-name { font-size: 20px; font-weight: 800; color: #f97316; margin: 0 0 2px; }
        .address { font-size: 11px; color: #9ca3af; margin: 0 0 16px; }
        .divider { border: none; border-top: 1px solid #e5e7eb; margin: 12px 0; }
        .label { font-size: 10px; color: #9ca3af; text-transform: uppercase; letter-spacing: 0.05em; }
        .value { font-size: 13px; color: #111; font-weight: 500; margin-bottom: 8px; }
        .badge { display: inline-block; background: #f97316; color: white; font-size: 10px; padding: 2px 10px; border-radius: 99px; font-weight: 600; }
      </style></head><body>
      <div class="card">
        <p class="gym-name">Gym Management System</p>
        <p class="address">Jl. Qlipoth Tree No. 5, Yogyakarta</p>
        <span class="badge">MEMBER CARD</span>
        <hr class="divider">
        <p class="label">Member ID</p><p class="value">${e(item.member_id)}</p>
        <p class="label">Nama</p><p class="value">${e(item.nama_member)}</p>
        <p class="label">Alamat</p><p class="value">${e(item.alamat)}</p>
        <p class="label">Telepon</p><p class="value">${e(item.telepon)}</p>
      </div>
      </body></html>
    `
}
