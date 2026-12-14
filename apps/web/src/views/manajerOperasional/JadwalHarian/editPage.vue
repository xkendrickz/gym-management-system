<template>
  <div class="page-header">
    <h2 class="page-title">Edit Jadwal Harian</h2>
    <p class="page-subtitle">Ubah status kelas hari ini</p>
  </div>

  <v-card class="form-card" rounded="xl">
    <v-card-text class="pa-6">
      <div v-if="fetchLoading" class="d-flex justify-center pa-8">
        <v-progress-circular indeterminate color="primary" />
      </div>
      <form v-else @submit.prevent="update">
        <div>
          <p class="field-label">Status Kelas</p>
          <v-select
            v-model="form.status"
            :items="statusItems"
            placeholder="Pilih status"
            variant="outlined"
            density="comfortable"
            :error-messages="errors.status"
          />
        </div>
        <div v-if="form.status === 'Digantikan'" class="mt-4">
          <p class="field-label">Instruktur Pengganti</p>
          <v-select
            v-model="form.id_instruktur_pengganti"
            :items="instrukturItems"
            item-title="nama_instruktur"
            item-value="id_instruktur"
            placeholder="Pilih instruktur"
            variant="outlined"
            density="comfortable"
            :error-messages="errors.id_instruktur_pengganti"
          />
        </div>
        <p v-if="form.status === 'Libur'" class="text-caption text-primary mt-2">
          Semua booking kelas ini akan dibatalkan dan deposit member dikembalikan. Status Libur
          tidak bisa diubah lagi.
        </p>
        <v-divider class="my-6" />
        <div class="form-actions">
          <v-btn
            variant="outlined"
            color="grey"
            rounded="lg"
            @click="router.push({ name: 'mo.jadwalHarian.index' })"
            >Batal</v-btn
          >
          <v-btn type="submit" :loading="loading" rounded="lg" class="save-btn">
            <v-icon start>mdi-content-save</v-icon>Simpan
          </v-btn>
        </div>
      </form>
    </v-card-text>
  </v-card>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useForm } from '@/composables/useForm'
import api from '@/lib/axios'
import type { Instruktur, JadwalHarian } from '@/api/types'

const router = useRouter()
const route = useRoute()
const id = route.params.id
const statusItems = ['Normal', 'Libur', 'Digantikan']
const instrukturItems = ref<Instruktur[]>([])

const { form, errors, loading, fetchLoading, fetchData, submit } = useForm({
  status: '',
  id_instruktur_pengganti: null as number | null,
})

fetchData<JadwalHarian>(`/jadwalHarian/${id}`, (data) => ({
  status: data.label_status ?? 'Normal',
  id_instruktur_pengganti: data.id_instruktur_pengganti ?? null,
}))

onMounted(async () => {
  try {
    const res = await api.get('/instruktur', { params: { per_page: 100 } })
    instrukturItems.value = res.data.data
  } catch {
    /* the select stays empty */
  }
})

const update = () =>
  submit('put', `/jadwalHarian/${id}`, 'Berhasil Edit Jadwal!', 'mo.jadwalHarian.index')
</script>
