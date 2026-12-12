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
    'mo.jadwalUmum.index', 'mo.jadwalUmum.create', 'mo.jadwalUmum.edit',
    'mo.jadwalHarian.index', 'mo.jadwalHarian.edit', 'mo.izin.index',
    'mo.laporan.pendapatan', 'mo.laporan.kinerja',
    'admin.pegawai.index', 'kasir.depositreguler', 'kasir.masaAktif',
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
})
