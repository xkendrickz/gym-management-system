import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore, type Role } from '@/stores/auth'

declare module 'vue-router' {
  interface RouteMeta {
    requiresAuth?: boolean
    role?: Role
    /** The browser tab's title */
    title?: string
  }
}

const routes = [
  {
    path: '/',
    name: 'login',
    meta: { title: 'Masuk' },
    component: () => import('@/components/LoginPage.vue'),
  },

  // The weekly schedule for guests
  {
    path: '/jadwal',
    name: 'jadwal',
    meta: { title: 'Jadwal kelas' },
    component: () => import('@/views/Guest/JadwalPage.vue'),
  },

  // Member and instructor screens (the installable app)
  {
    path: '/member',
    component: () => import('@/components/MemberApp.vue'),
    meta: { requiresAuth: true, role: 'member' as const },
    children: [
      {
        path: '',
        name: 'member.beranda',
        meta: { title: 'Kelas' },
        component: () => import('@/views/Member/KelasPage.vue'),
      },
      {
        path: 'gym',
        name: 'member.gym',
        meta: { title: 'Gym' },
        component: () => import('@/views/Member/GymPage.vue'),
      },
      {
        path: 'riwayat',
        name: 'member.riwayat',
        meta: { title: 'Riwayat' },
        component: () => import('@/views/Member/RiwayatPage.vue'),
      },
      {
        path: 'profil',
        name: 'member.profil',
        meta: { title: 'Profil' },
        component: () => import('@/views/Member/ProfilPage.vue'),
      },
      {
        path: 'notifikasi',
        name: 'member.notifikasi',
        meta: { title: 'Pemberitahuan' },
        component: () => import('@/components/NotifikasiPage.vue'),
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
        meta: { title: 'Hari ini' },
        component: () => import('@/views/Instruktur/KelasPage.vue'),
      },
      {
        path: 'jadwal',
        name: 'instruktur.jadwal',
        meta: { title: 'Jadwal' },
        component: () => import('@/views/Instruktur/JadwalPage.vue'),
      },
      {
        path: 'riwayat',
        name: 'instruktur.riwayat',
        meta: { title: 'Riwayat' },
        component: () => import('@/views/Instruktur/RiwayatPage.vue'),
      },
      {
        path: 'profil',
        name: 'instruktur.profil',
        meta: { title: 'Profil' },
        component: () => import('@/views/Instruktur/ProfilPage.vue'),
      },
      {
        path: 'notifikasi',
        name: 'instruktur.notifikasi',
        meta: { title: 'Pemberitahuan' },
        component: () => import('@/components/NotifikasiPage.vue'),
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
        meta: { title: 'Beranda' },
        component: () => import('@/views/Admin/BerandaPage.vue'),
      },
      {
        path: 'pegawai',
        name: 'admin.pegawai.index',
        meta: { title: 'Akun pegawai' },
        component: () => import('@/views/Admin/Pegawai/indexPage.vue'),
      },
      {
        path: 'pegawai/create',
        name: 'admin.pegawai.create',
        meta: { title: 'Tambah akun pegawai' },
        component: () => import('@/views/Admin/Pegawai/createPage.vue'),
      },
      {
        path: 'pegawai/edit/:id',
        name: 'admin.pegawai.edit',
        meta: { title: 'Ubah akun pegawai' },
        component: () => import('@/views/Admin/Pegawai/editPage.vue'),
      },
      {
        path: 'instruktur',
        name: 'admin.instruktur.index',
        meta: { title: 'Instruktur' },
        component: () => import('@/views/Admin/Instruktur/indexPage.vue'),
      },
      {
        path: 'instruktur/create',
        name: 'admin.instruktur.create',
        meta: { title: 'Tambah instruktur' },
        component: () => import('@/views/Admin/Instruktur/createPage.vue'),
      },
      {
        path: 'instruktur/edit/:id',
        name: 'admin.instruktur.edit',
        meta: { title: 'Ubah instruktur' },
        component: () => import('@/views/Admin/Instruktur/editPage.vue'),
      },
      {
        path: 'kelas',
        name: 'admin.kelas.index',
        meta: { title: 'Kelas' },
        component: () => import('@/views/Admin/Kelas/indexPage.vue'),
      },
      {
        path: 'kelas/create',
        name: 'admin.kelas.create',
        meta: { title: 'Tambah kelas' },
        component: () => import('@/views/Admin/Kelas/createPage.vue'),
      },
      {
        path: 'kelas/edit/:id',
        name: 'admin.kelas.edit',
        meta: { title: 'Ubah kelas' },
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
        meta: { title: 'Beranda' },
        component: () => import('@/views/manajerOperasional/BerandaPage.vue'),
      },
      {
        path: 'jadwalUmum',
        name: 'mo.jadwalUmum.index',
        meta: { title: 'Jadwal umum' },
        component: () => import('@/views/manajerOperasional/JadwalUmum/indexPage.vue'),
      },
      {
        path: 'jadwalUmum/create',
        name: 'mo.jadwalUmum.create',
        meta: { title: 'Tambah jadwal umum' },
        component: () => import('@/views/manajerOperasional/JadwalUmum/createPage.vue'),
      },
      {
        path: 'jadwalUmum/edit/:id',
        name: 'mo.jadwalUmum.edit',
        meta: { title: 'Ubah jadwal umum' },
        component: () => import('@/views/manajerOperasional/JadwalUmum/editPage.vue'),
      },
      {
        path: 'jadwalHarian',
        name: 'mo.jadwalHarian.index',
        meta: { title: 'Jadwal harian' },
        component: () => import('@/views/manajerOperasional/JadwalHarian/indexPage.vue'),
      },
      {
        path: 'jadwalHarian/edit/:id',
        name: 'mo.jadwalHarian.edit',
        meta: { title: 'Ubah jadwal harian' },
        component: () => import('@/views/manajerOperasional/JadwalHarian/editPage.vue'),
      },
      {
        path: 'izin',
        name: 'mo.izin.index',
        meta: { title: 'Izin instruktur' },
        component: () => import('@/views/manajerOperasional/Izin/indexPage.vue'),
      },
      {
        path: 'pembatalan',
        name: 'mo.pembatalan',
        meta: { title: 'Pembatalan transaksi' },
        component: () => import('@/views/manajerOperasional/Pembatalan/indexPage.vue'),
      },
      {
        path: 'presensiInstruktur',
        name: 'mo.presensiInstruktur',
        meta: { title: 'Presensi instruktur' },
        component: () => import('@/views/manajerOperasional/PresensiInstruktur/indexPage.vue'),
      },
      {
        path: 'laporan/pendapatan',
        name: 'mo.laporan.pendapatan',
        meta: { title: 'Laporan pendapatan' },
        component: () => import('@/views/manajerOperasional/Laporan/laporanPendapatanPage.vue'),
      },
      {
        path: 'laporan/aktivitasKelas',
        name: 'mo.laporan.aktivitasKelas',
        meta: { title: 'Laporan aktivitas kelas' },
        component: () => import('@/views/manajerOperasional/Laporan/laporanAktivitasKelasPage.vue'),
      },
      {
        path: 'laporan/aktivitasGym',
        name: 'mo.laporan.aktivitasGym',
        meta: { title: 'Laporan aktivitas gym' },
        component: () => import('@/views/manajerOperasional/Laporan/laporanAktivitasGymPage.vue'),
      },
      {
        path: 'laporan/kinerja',
        name: 'mo.laporan.kinerja',
        meta: { title: 'Laporan kinerja instruktur' },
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
        meta: { title: 'Beranda' },
        component: () => import('@/views/Kasir/BerandaPage.vue'),
      },
      {
        path: 'member',
        name: 'kasir.member.index',
        meta: { title: 'Member' },
        component: () => import('@/views/Kasir/Member/indexPage.vue'),
      },
      {
        path: 'member/create',
        name: 'kasir.member.create',
        meta: { title: 'Tambah member' },
        component: () => import('@/views/Kasir/Member/createPage.vue'),
      },
      {
        path: 'member/edit/:id',
        name: 'kasir.member.edit',
        meta: { title: 'Ubah member' },
        component: () => import('@/views/Kasir/Member/editPage.vue'),
      },
      {
        path: 'member/:id(\\d+)',
        name: 'kasir.member.detail',
        meta: { title: 'Detail member' },
        component: () => import('@/views/Kasir/Member/detailPage.vue'),
      },
      {
        path: 'transaksi',
        name: 'kasir.transaksi',
        meta: { title: 'Daftar transaksi' },
        component: () => import('@/views/Kasir/Transaksi/daftarPage.vue'),
      },
      {
        path: 'aktivasi',
        name: 'kasir.aktivasi',
        meta: { title: 'Aktivasi member' },
        component: () => import('@/views/Kasir/Transaksi/aktivasiPage.vue'),
      },
      {
        path: 'depositReguler',
        name: 'kasir.depositreguler',
        meta: { title: 'Deposit reguler' },
        component: () => import('@/views/Kasir/Transaksi/depositRegulerPage.vue'),
      },
      {
        path: 'depositKelas',
        name: 'kasir.depositkelas',
        meta: { title: 'Deposit kelas' },
        component: () => import('@/views/Kasir/Transaksi/depositKelasPage.vue'),
      },
      {
        path: 'masaAktif',
        name: 'kasir.masaAktif',
        meta: { title: 'Masa aktif & paket' },
        component: () => import('@/views/Kasir/masaAktifPage.vue'),
      },
      {
        path: 'presensi/gym',
        name: 'kasir.presensiGym',
        meta: { title: 'Presensi gym' },
        component: () => import('@/views/Kasir/Presensi/PresensiGym.vue'),
      },
      {
        path: 'presensi/kelas',
        name: 'kasir.presensiKelas',
        meta: { title: 'Presensi kelas' },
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
    meta: { title: 'Halaman tidak ditemukan' },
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

// Print pages name their own tab, which is also the name of a saved PDF
router.afterEach((to) => {
  document.title = [to.meta.title, 'Gym Management System'].filter(Boolean).join(' · ')
})

export default router
