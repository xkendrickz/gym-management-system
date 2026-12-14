import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore, type Role } from '@/stores/auth'

declare module 'vue-router' {
  interface RouteMeta {
    requiresAuth?: boolean
    role?: Role
  }
}

const routes = [
  {
    path: '/',
    name: 'login',
    component: () => import('@/components/LoginPage.vue'),
  },

  // The weekly schedule for guests
  {
    path: '/jadwal',
    name: 'jadwal',
    component: () => import('@/views/Guest/JadwalPage.vue'),
  },

  // Member and instructor screens (the installable app)
  {
    path: '/member',
    component: () => import('@/components/MemberApp.vue'),
    meta: { requiresAuth: true, role: 'member' as const },
    children: [
      { path: '', name: 'member.beranda', component: () => import('@/views/Member/KelasPage.vue') },
      { path: 'gym', name: 'member.gym', component: () => import('@/views/Member/GymPage.vue') },
      {
        path: 'riwayat',
        name: 'member.riwayat',
        component: () => import('@/views/Member/RiwayatPage.vue'),
      },
      {
        path: 'profil',
        name: 'member.profil',
        component: () => import('@/views/Member/ProfilPage.vue'),
      },
    ],
  },
  {
    path: '/instruktur',
    component: () => import('@/components/InstrukturApp.vue'),
    meta: { requiresAuth: true, role: 'instruktur' as const },
    children: [
      {
        path: '',
        name: 'instruktur.beranda',
        component: () => import('@/views/Instruktur/KelasPage.vue'),
      },
      {
        path: 'jadwal',
        name: 'instruktur.jadwal',
        component: () => import('@/views/Instruktur/JadwalPage.vue'),
      },
      {
        path: 'riwayat',
        name: 'instruktur.riwayat',
        component: () => import('@/views/Instruktur/RiwayatPage.vue'),
      },
      {
        path: 'profil',
        name: 'instruktur.profil',
        component: () => import('@/views/Instruktur/ProfilPage.vue'),
      },
    ],
  },

  {
    path: '/admin',
    component: () => import('@/components/AdminDashboard.vue'),
    meta: { requiresAuth: true, role: 'admin' as const },
    children: [
      {
        path: '',
        name: 'admin.beranda',
        component: () => import('@/views/Admin/BerandaPage.vue'),
      },
      {
        path: 'pegawai',
        name: 'admin.pegawai.index',
        component: () => import('@/views/Admin/Pegawai/indexPage.vue'),
      },
      {
        path: 'pegawai/create',
        name: 'admin.pegawai.create',
        component: () => import('@/views/Admin/Pegawai/createPage.vue'),
      },
      {
        path: 'pegawai/edit/:id',
        name: 'admin.pegawai.edit',
        component: () => import('@/views/Admin/Pegawai/editPage.vue'),
      },
      {
        path: 'instruktur',
        name: 'admin.instruktur.index',
        component: () => import('@/views/Admin/Instruktur/indexPage.vue'),
      },
      {
        path: 'instruktur/create',
        name: 'admin.instruktur.create',
        component: () => import('@/views/Admin/Instruktur/createPage.vue'),
      },
      {
        path: 'instruktur/edit/:id',
        name: 'admin.instruktur.edit',
        component: () => import('@/views/Admin/Instruktur/editPage.vue'),
      },
      {
        path: 'kelas',
        name: 'admin.kelas.index',
        component: () => import('@/views/Admin/Kelas/indexPage.vue'),
      },
      {
        path: 'kelas/create',
        name: 'admin.kelas.create',
        component: () => import('@/views/Admin/Kelas/createPage.vue'),
      },
      {
        path: 'kelas/edit/:id',
        name: 'admin.kelas.edit',
        component: () => import('@/views/Admin/Kelas/editPage.vue'),
      },
    ],
  },

  {
    path: '/mo',
    component: () => import('@/components/MODashboard.vue'),
    meta: { requiresAuth: true, role: 'mo' as const },
    children: [
      {
        path: '',
        name: 'mo.beranda',
        component: () => import('@/views/manajerOperasional/BerandaPage.vue'),
      },
      {
        path: 'jadwalUmum',
        name: 'mo.jadwalUmum.index',
        component: () => import('@/views/manajerOperasional/JadwalUmum/indexPage.vue'),
      },
      {
        path: 'jadwalUmum/create',
        name: 'mo.jadwalUmum.create',
        component: () => import('@/views/manajerOperasional/JadwalUmum/createPage.vue'),
      },
      {
        path: 'jadwalUmum/edit/:id',
        name: 'mo.jadwalUmum.edit',
        component: () => import('@/views/manajerOperasional/JadwalUmum/editPage.vue'),
      },
      {
        path: 'jadwalHarian',
        name: 'mo.jadwalHarian.index',
        component: () => import('@/views/manajerOperasional/JadwalHarian/indexPage.vue'),
      },
      {
        path: 'jadwalHarian/edit/:id',
        name: 'mo.jadwalHarian.edit',
        component: () => import('@/views/manajerOperasional/JadwalHarian/editPage.vue'),
      },
      {
        path: 'izin',
        name: 'mo.izin.index',
        component: () => import('@/views/manajerOperasional/Izin/indexPage.vue'),
      },
      {
        path: 'presensiInstruktur',
        name: 'mo.presensiInstruktur',
        component: () => import('@/views/manajerOperasional/PresensiInstruktur/indexPage.vue'),
      },
      {
        path: 'laporan/pendapatan',
        name: 'mo.laporan.pendapatan',
        component: () => import('@/views/manajerOperasional/Laporan/laporanPendapatanPage.vue'),
      },
      {
        path: 'laporan/aktivitasKelas',
        name: 'mo.laporan.aktivitasKelas',
        component: () => import('@/views/manajerOperasional/Laporan/laporanAktivitasKelasPage.vue'),
      },
      {
        path: 'laporan/aktivitasGym',
        name: 'mo.laporan.aktivitasGym',
        component: () => import('@/views/manajerOperasional/Laporan/laporanAktivitasGymPage.vue'),
      },
      {
        path: 'laporan/kinerja',
        name: 'mo.laporan.kinerja',
        component: () =>
          import('@/views/manajerOperasional/Laporan/laporanKinerjaInstrukturPage.vue'),
      },
    ],
  },

  {
    path: '/kasir',
    component: () => import('@/components/KasirDashboard.vue'),
    meta: { requiresAuth: true, role: 'kasir' as const },
    children: [
      {
        path: '',
        name: 'kasir.beranda',
        component: () => import('@/views/Kasir/BerandaPage.vue'),
      },
      {
        path: 'member',
        name: 'kasir.member.index',
        component: () => import('@/views/Kasir/Member/indexPage.vue'),
      },
      {
        path: 'member/create',
        name: 'kasir.member.create',
        component: () => import('@/views/Kasir/Member/createPage.vue'),
      },
      {
        path: 'member/edit/:id',
        name: 'kasir.member.edit',
        component: () => import('@/views/Kasir/Member/editPage.vue'),
      },
      {
        path: 'aktivasi',
        name: 'kasir.aktivasi',
        component: () => import('@/views/Kasir/Transaksi/aktivasiPage.vue'),
      },
      {
        path: 'depositReguler',
        name: 'kasir.depositreguler',
        component: () => import('@/views/Kasir/Transaksi/depositRegulerPage.vue'),
      },
      {
        path: 'depositKelas',
        name: 'kasir.depositkelas',
        component: () => import('@/views/Kasir/Transaksi/depositKelasPage.vue'),
      },
      {
        path: 'masaAktif',
        name: 'kasir.masaAktif',
        component: () => import('@/views/Kasir/masaAktifPage.vue'),
      },
      {
        path: 'presensi/gym',
        name: 'kasir.presensiGym',
        component: () => import('@/views/Kasir/Presensi/PresensiGym.vue'),
      },
      {
        path: 'presensi/kelas',
        name: 'kasir.presensiKelas',
        component: () => import('@/views/Kasir/Presensi/PresensiKelas.vue'),
      },
    ],
  },

  // Printable receipts, member cards and reports (no dashboard around them)
  {
    path: '/print/struk/:type/:id',
    name: 'print.struk',
    component: () => import('@/views/Print/StrukPage.vue'),
    meta: { requiresAuth: true, role: 'kasir' as const },
  },
  {
    path: '/print/laporan/:jenis',
    name: 'print.laporan',
    component: () => import('@/views/Print/LaporanPage.vue'),
    meta: { requiresAuth: true, role: 'mo' as const },
  },

  // 404
  {
    path: '/:pathMatch(.*)*',
    name: 'not-found',
    component: () => import('@/views/NotFoundPage.vue'),
  },
]

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
})

// FR-AUT-04: a signed-in user who opens another role's page, or the login
// page, lands on their own dashboard
router.beforeEach((to) => {
  const auth = useAuthStore()
  const home = auth.isLoggedIn && auth.role ? { name: `${auth.role}.beranda` } : null

  if (to.meta.requiresAuth && !auth.isLoggedIn) {
    return { name: 'login' }
  }
  if (home && (to.name === 'login' || (to.meta.role && auth.role !== to.meta.role))) {
    return home
  }
  return true
})

export default router
