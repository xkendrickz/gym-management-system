<template>
	<div class="page-header">
		<h2 class="page-title">Deposit Reguler</h2>
		<p class="page-subtitle">Top up deposit uang member (bonus Rp 300.000 tiap Rp 3.000.000 bila sisa deposit minimal Rp 500.000)</p>
	</div>

	<v-card class="form-card" rounded="xl">
		<v-card-text class="pa-6">
			<form @submit.prevent="store">
				<div class="form-grid">
					<div>
						<p class="field-label">Member</p>
						<v-select v-model="form.id_member" :items="members" item-title="nama_member"
							item-value="id_member" placeholder="Pilih member" variant="outlined" density="comfortable"
							color="orange" bg-color="#1a1a1a" :error-messages="errors.id_member" />
					</div>
					<div>
						<p class="field-label">Kasir</p>
						<v-text-field :model-value="auth.user?.name" readonly variant="outlined" density="comfortable"
							color="orange" bg-color="#1a1a1a" hint="Transaksi dicatat atas nama akun yang login" persistent-hint />
					</div>
					<div>
						<p class="field-label">Jumlah Deposit (Rp)</p>
						<v-text-field v-model.number="form.deposit" type="number" min="1" placeholder="Contoh: 3000000"
							variant="outlined" density="comfortable" color="orange" bg-color="#1a1a1a"
							:error-messages="errors.deposit" />
					</div>
				</div>
				<v-divider class="my-6" style="border-color: rgba(255,255,255,0.06);" />
				<div class="form-actions">
					<v-btn type="submit" :loading="loading" rounded="lg" class="save-btn"
						prepend-icon="mdi-cash-plus">
						Proses Deposit
					</v-btn>
				</div>
			</form>
		</v-card-text>
	</v-card>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { useToast } from 'vue-toastification'
import { useStruk } from '@/composables/useStruk'
import { useAuthStore } from '@/stores/auth'
import api from '@/lib/axios'

const toast = useToast()
const auth = useAuthStore()
const { printStruk } = useStruk()
const loading = ref(false)
const members = ref<any[]>([])

const form = reactive<{ id_member: number | ''; deposit: number | '' }>({ id_member: '', deposit: '' })
const errors = ref<Record<string, string[]>>({})

onMounted(async () => {
	try {
		const res = await api.get('/member')
		members.value = res.data.data
	} catch { toast.error('Gagal memuat data.', { timeout: 2000 }) }
})

async function store() {
	loading.value = true
	errors.value = {}
	try {
		const res = await api.post('/depositReguler', form)
		const detail = await api.get(`/depositReguler/${res.data.data.id_deposit_reguler}`)
		printStruk('depositReguler', detail.data.data)
		toast.success('Berhasil Deposit Reguler!', { timeout: 2000 })
		form.id_member = ''
		form.deposit = ''
	} catch (e: any) {
		if (e.response?.data?.errors) errors.value = e.response.data.errors
		else toast.error('Gagal memproses deposit.', { timeout: 2000 })
	} finally { loading.value = false }
}
</script>
