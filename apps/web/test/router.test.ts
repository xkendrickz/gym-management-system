import { describe, it, expect, beforeEach } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import router from '@/router'
import { useAuthStore } from '@/stores/auth'

describe('router', () => {
  beforeEach(async () => {
    localStorage.clear()
    setActivePinia(createPinia())
    await router.push('/')
  })

  // Every route name a page links to must exist, or Vue Router throws.
  it.each([
    'mo.jadwalUmum.index',
    'mo.jadwalUmum.create',
    'mo.jadwalUmum.edit',
    'mo.jadwalHarian.index',
    'mo.jadwalHarian.edit',
    'mo.izin.index',
    'mo.laporan.pendapatan',
    'mo.laporan.kinerja',
    'admin.pegawai.index',
    'kasir.depositreguler',
    'kasir.masaAktif',
    'kasir.member.detail',
    'kasir.transaksi',
    'mo.presensiInstruktur',
    'jadwal',
    'member.beranda',
    'member.gym',
    'member.riwayat',
    'member.profil',
    'member.notifikasi',
    'instruktur.beranda',
    'instruktur.jadwal',
    'instruktur.riwayat',
    'instruktur.profil',
    'instruktur.notifikasi',
  ])('defines %s', (name) => {
    expect(router.hasRoute(name)).toBe(true)
  })

  it('FR-AUT-04 lets MO into MO pages and sends them home from admin pages', async () => {
    useAuthStore().login({ name: 'MO', email: '' }, 'token', 'mo')

    await router.push({ name: 'mo.jadwalUmum.index' })
    expect(router.currentRoute.value.name).toBe('mo.jadwalUmum.index')

    await router.push({ name: 'admin.pegawai.index' })
    expect(router.currentRoute.value.name).toBe('mo.beranda')
  })

  it('FR-AUT-04 sends admin from MO pages and the login page to the admin dashboard', async () => {
    useAuthStore().login({ name: 'Admin', email: '' }, 'token', 'admin')

    await router.push({ name: 'mo.izin.index' })
    expect(router.currentRoute.value.name).toBe('admin.beranda')

    await router.push('/')
    expect(router.currentRoute.value.name).toBe('admin.beranda')
  })

  it('FR-AUT-04 sends a signed-out user to the login page', async () => {
    await router.push({ name: 'kasir.member.index' })
    expect(router.currentRoute.value.name).toBe('login')
  })

  it('FR-AUT-04 keeps members and instructors on their own screens', async () => {
    useAuthStore().login({ id: 7, name: 'Budi', email: '' }, 'token', 'member')
    await router.push({ name: 'member.gym' })
    expect(router.currentRoute.value.name).toBe('member.gym')

    await router.push({ name: 'kasir.member.index' })
    expect(router.currentRoute.value.name).toBe('member.beranda')

    await router.push({ name: 'instruktur.jadwal' })
    expect(router.currentRoute.value.name).toBe('member.beranda')
  })

  it('names the browser tab after the page', async () => {
    useAuthStore().login({ name: 'Kasir', email: '' }, 'token', 'kasir')
    await router.push({ name: 'kasir.member.index' })
    expect(document.title).toBe('Member · Gym Management System')
  })

  it('lets anyone see the guest schedule', async () => {
    await router.push({ name: 'jadwal' })
    expect(router.currentRoute.value.name).toBe('jadwal')
  })
})
