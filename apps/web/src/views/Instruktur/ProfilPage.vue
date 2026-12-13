<template>
	<div>
		<v-progress-linear v-if="loading" indeterminate color="orange" />
		<template v-else-if="profile">
			<div class="app-card">
				<p class="app-card-title">{{ profile.nama_instruktur }}</p>
				<p class="app-card-meta">Instruktur</p>
			</div>
			<div class="app-card">
				<InfoRow label="Tanggal lahir" :value="tanggal(profile.tanggal_lahir)" />
				<InfoRow label="Total terlambat bulan ini" :value="`${profile.waktu_terlambat} menit`" />
			</div>
		</template>
	</div>
</template>

<script setup lang="ts">
import api from '@/lib/axios'
import { useAuthStore } from '@/stores/auth'
import { useResource } from '@/composables/useApp'
import { tanggal } from '@/lib/format'
import InfoRow from '@/components/InfoRow.vue'
import type { Envelope, ProfileInstruktur } from '@/api/types'

const idInstruktur = useAuthStore().user?.id
const { data: profile, loading } = useResource<ProfileInstruktur | null>(
	async () => (await api.get<Envelope<ProfileInstruktur>>(`/profileInstruktur/${idInstruktur}`)).data.data,
	null,
)
</script>
