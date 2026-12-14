import { request, type APIRequestContext } from '@playwright/test'

// Demo data for the smoke tests, made through the API as the demo admin, MO
// and kasir would: two classes and instructors, a weekly schedule with next
// week's sessions, and an active member with a regular balance.
export const API = 'http://127.0.0.1:8000/api/'

export const MEMBER = { username: 'budi', password: 'budi12345', name: 'Budi Santoso' }
export const INSTRUKTUR = { username: 'sari', password: 'sari12345', name: 'Sari Wulandari' }

async function call<T>(
  api: APIRequestContext,
  method: 'post' | 'get',
  path: string,
  token: string | null,
  data?: object,
): Promise<T> {
  const res = await api[method](path, {
    data,
    headers: { Accept: 'application/json', ...(token ? { Authorization: `Bearer ${token}` } : {}) },
  })
  if (!res.ok())
    throw new Error(`${method.toUpperCase()} ${path}: ${res.status()} ${await res.text()}`)
  return (await res.json()).data as T
}

export default async function seed() {
  const api = await request.newContext({ baseURL: API })
  const token = async (username: string, password: string) =>
    (await call<{ token: string }>(api, 'post', 'login', null, { username, password })).token

  const admin = await token('admin', 'admin123')
  const mo = await token('mo', 'mo123')
  const kasir = await token('kasir', 'kasir123')

  // Already seeded (a local re-run against the same database)
  const existing = await call<unknown[]>(api, 'get', 'kelas', admin)
  if (existing.length > 0) return

  type Created = Record<string, number>
  const yoga = (
    await call<Created>(api, 'post', 'kelas', admin, { nama_kelas: 'Yoga', tarif: 150000 })
  ).id_kelas
  const zumba = (
    await call<Created>(api, 'post', 'kelas', admin, { nama_kelas: 'Zumba', tarif: 100000 })
  ).id_kelas
  const sari = (
    await call<Created>(api, 'post', 'instruktur', admin, {
      nama_instruktur: INSTRUKTUR.name,
      tanggal_lahir: '1992-04-01',
      username: INSTRUKTUR.username,
      password: INSTRUKTUR.password,
    })
  ).id_instruktur
  const andi = (
    await call<Created>(api, 'post', 'instruktur', admin, {
      nama_instruktur: 'Andi Pratama',
      tanggal_lahir: '1990-02-11',
      username: 'andi',
      password: 'andi12345',
    })
  ).id_instruktur

  for (const hari of [
    'monday',
    'tuesday',
    'wednesday',
    'thursday',
    'friday',
    'saturday',
    'sunday',
  ]) {
    await call(api, 'post', 'jadwalUmum', mo, {
      hari,
      id_kelas: yoga,
      id_instruktur: sari,
      jam: '08:00',
    })
    await call(api, 'post', 'jadwalUmum', mo, {
      hari,
      id_kelas: zumba,
      id_instruktur: andi,
      jam: '17:00',
    })
  }
  await call(api, 'post', 'jadwalHarian', mo)

  const { id_member } = await call<Created>(api, 'post', 'member', kasir, {
    nama_member: MEMBER.name,
    alamat: 'Jl. Kaliurang 5',
    tanggal_lahir: '1998-08-17',
    telepon: '081234567890',
    email: 'budi@example.com',
    username: MEMBER.username,
    password: MEMBER.password,
  })
  await call(api, 'post', 'aktivasi', kasir, { id_member })
  await call(api, 'post', 'depositReguler', kasir, { id_member, deposit: 1000000 })

  await api.dispose()
}
