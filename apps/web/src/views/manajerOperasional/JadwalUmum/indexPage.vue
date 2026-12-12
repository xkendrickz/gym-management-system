<template>
	<div class="page-header">
		<div>
			<h2 class="page-title">Jadwal Umum</h2>
			<p class="page-subtitle">Kelola jadwal kelas mingguan</p>
		</div>
		<v-btn :to="{ name: 'mo.jadwalUmum.create' }" rounded="lg" class="new-btn" prepend-icon="mdi-plus">
			Tambah Jadwal
		</v-btn>
	</div>

	<div v-if="loading" class="d-flex justify-center pa-8">
		<v-progress-circular indeterminate color="orange" />
	</div>

	<template v-else>
		<v-card v-for="section in sections" :key="section.label" class="table-card mb-4" rounded="xl">
			<v-card-text class="pa-6">
				<p class="section-label">{{ section.label }}</p>
				<div class="table-wrapper">
					<table class="data-table">
						<thead>
							<tr>
								<th>Hari</th>
								<th>Jam</th>
								<th>Kelas</th>
								<th>Instruktur</th>
								<th>Tarif</th>
								<th>Aksi</th>
							</tr>
						</thead>
						<tbody>
							<tr v-if="section.items.length === 0">
								<td colspan="6" class="empty-row">Tidak ada jadwal.</td>
							</tr>
							<!-- One row per weekly slot, so two slots of a class on one day both show -->
							<tr v-for="item in section.items" :key="item.id_jadwal_umum">
								<td>{{ namaHari(item.hari) }}</td>
								<td>{{ jam(item.jam) }}</td>
								<td>{{ item.nama_kelas }}</td>
								<td>{{ item.nama_instruktur }}</td>
								<td>{{ rupiah(item.tarif) }}</td>
								<td>
									<div class="action-btns">
										<v-btn :to="{ name: 'mo.jadwalUmum.edit', params: { id: item.id_jadwal_umum } }"
											icon variant="text" color="blue" size="small" aria-label="Ubah">
											<v-icon size="18">mdi-pencil</v-icon>
										</v-btn>
										<v-btn icon variant="text" color="red" size="small" aria-label="Hapus"
											@click="confirmDelete(item.id_jadwal_umum)">
											<v-icon size="18">mdi-trash-can-outline</v-icon>
										</v-btn>
									</div>
								</td>
							</tr>
						</tbody>
					</table>
				</div>
			</v-card-text>
		</v-card>
	</template>

	<v-dialog v-model="deleteDialog" max-width="400">
		<v-card rounded="xl" style="background: #111111; border: 1px solid rgba(255,255,255,0.06);">
			<v-card-text class="pa-6">
				<p style="color: #f1f5f9; font-weight: 700; margin-bottom: 8px;">Hapus Jadwal?</p>
				<p style="color: #9ca3af; font-size: 0.875rem;">
					Kelas yang sudah lewat tetap tersimpan. Jika ada kelas mendatang yang sudah dibooking, liburkan dulu di Jadwal Harian.
				</p>
			</v-card-text>
			<v-card-actions class="px-6 pb-6 pt-0">
				<v-spacer />
				<v-btn variant="outlined" color="grey" rounded="lg" @click="deleteDialog = false">Batal</v-btn>
				<v-btn color="red" variant="flat" rounded="lg" :loading="deleteLoading"
					@click="deleteJadwal">Hapus</v-btn>
			</v-card-actions>
		</v-card>
	</v-dialog>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useToast } from 'vue-toastification'
import api from '@/lib/axios'
import { jam, rupiah } from '@/lib/format'

const toast = useToast()
const jadwal = ref<any[]>([])
const loading = ref(true)
const deleteDialog = ref(false)
const deleteLoading = ref(false)
const toDeleteId = ref<number | null>(null)

const DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday']
const NAMA_HARI: Record<string, string> = {
	monday: 'Senin', tuesday: 'Selasa', wednesday: 'Rabu', thursday: 'Kamis',
	friday: 'Jumat', saturday: 'Sabtu', sunday: 'Minggu',
}
const namaHari = (hari: string) => NAMA_HARI[hari] ?? hari

const sorted = computed(() => [...jadwal.value].sort((a, b) =>
	DAYS.indexOf(a.hari) - DAYS.indexOf(b.hari) || String(a.jam).localeCompare(String(b.jam))))

const sections = computed(() => [
	{ label: '🌅 KELAS PAGI (00:00 - 11:59)', items: sorted.value.filter(i => i.jam < '12:00') },
	{ label: '🌆 KELAS SORE (12:00 - 23:59)', items: sorted.value.filter(i => i.jam >= '12:00') },
])

onMounted(async () => {
	try {
		const res = await api.get('/jadwalUmum')
		jadwal.value = res.data.data
	} catch { toast.error('Gagal memuat data.', { timeout: 2000 }) }
	finally { loading.value = false }
})

function confirmDelete(id: number) { toDeleteId.value = id; deleteDialog.value = true }

async function deleteJadwal() {
	if (!toDeleteId.value) return
	deleteLoading.value = true
	try {
		await api.delete(`/jadwalUmum/${toDeleteId.value}`)
		jadwal.value = jadwal.value.filter(j => j.id_jadwal_umum !== toDeleteId.value)
		toast.success('Berhasil Hapus Jadwal!', { timeout: 2000 })
		deleteDialog.value = false
	} catch (e: any) {
		toast.error(e?.response?.data?.message ?? 'Gagal menghapus jadwal.', { timeout: 4000 })
	} finally { deleteLoading.value = false }
}
</script>
