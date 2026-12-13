<template>
	<div>
		<p v-if="!history.loading.value && history.items.value.length === 0" class="app-empty">Belum ada riwayat.</p>
		<div v-for="(h, i) in history.items.value" :key="i" class="app-card">
			<div class="app-card-row">
				<div>
					<p class="app-card-title">{{ h.nama_kelas }}</p>
					<p class="app-card-meta">{{ tanggal(h.hari) }}</p>
					<p v-if="h.mulai_kelas" class="app-card-meta">
						{{ jam(h.mulai_kelas) }} – {{ jam(h.selesai_kelas) }}
					</p>
					<p v-if="h.izin" class="app-card-meta">Izin: {{ h.izin }}</p>
				</div>
				<span v-if="h.izin" class="app-chip muted">Izin</span>
				<span v-else-if="h.terlambat_menit" class="app-chip danger">Terlambat {{ h.terlambat_menit }} mnt</span>
				<span v-else-if="h.mulai_kelas" class="app-chip success">Tepat waktu</span>
			</div>
		</div>
		<MoreButton :list="history" />
	</div>
</template>

<script setup lang="ts">
import { useAuthStore } from '@/stores/auth'
import { usePagedList } from '@/composables/useApp'
import { jam, tanggal } from '@/lib/format'
import MoreButton from '@/components/MoreButton.vue'
import type { HistoryInstruktur } from '@/api/types'

// FR-ATT-06: sessions taught with times, and leave taken
const idInstruktur = useAuthStore().user?.id
const history = usePagedList<HistoryInstruktur>(() => `/historyInstruktur/${idInstruktur}`)
history.more()
</script>
