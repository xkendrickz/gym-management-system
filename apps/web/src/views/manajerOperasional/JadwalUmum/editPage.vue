<template>
  <div class="page-header">
    <h2 class="page-title">Edit Jadwal Umum</h2>
    <p class="page-subtitle">
      Ubah hari, jam, kelas atau instruktur. Jadwal harian yang sudah dibuat tidak ikut berubah.
    </p>
  </div>

  <v-card class="form-card" rounded="xl">
    <v-card-text class="pa-6">
      <div v-if="fetchLoading" class="d-flex justify-center pa-8">
        <v-progress-circular indeterminate color="primary" />
      </div>
      <form v-else @submit.prevent="update">
        <div class="form-grid">
          <div>
            <p class="field-label">Hari</p>
            <v-select
              v-model="form.hari"
              :items="HARI"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.hari"
            />
          </div>
          <div>
            <p class="field-label">Kelas</p>
            <v-select
              v-model="form.id_kelas"
              :items="kelass"
              item-title="nama_kelas"
              item-value="id_kelas"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.id_kelas"
            />
          </div>
          <div>
            <p class="field-label">Instruktur</p>
            <v-select
              v-model="form.id_instruktur"
              :items="instrukturs"
              item-title="nama_instruktur"
              item-value="id_instruktur"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.id_instruktur"
            />
          </div>
          <div>
            <p class="field-label">Jam</p>
            <v-text-field
              v-model="form.jam"
              type="time"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.jam"
            />
          </div>
        </div>
        <v-divider class="my-6" />
        <div class="form-actions">
          <v-btn
            variant="outlined"
            color="grey"
            rounded="lg"
            @click="router.push({ name: 'mo.jadwalUmum.index' })"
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
import type { Instruktur, JadwalUmum, Kelas } from '@/api/types'
import { HARI } from '@/lib/hari'
import api from '@/lib/axios'

const router = useRouter()
const route = useRoute()
const id = route.params.id

const { form, errors, loading, fetchLoading, fetchData, submit } = useForm({
  hari: '',
  jam: '',
  id_kelas: null as number | null,
  id_instruktur: null as number | null,
})
const kelass = ref<Kelas[]>([])
const instrukturs = ref<Instruktur[]>([])

fetchData<JadwalUmum>(`/jadwalUmum/${id}`, (data) => ({
  hari: data.hari,
  jam: String(data.jam).slice(0, 5),
  id_kelas: data.id_kelas,
  id_instruktur: data.id_instruktur,
}))

onMounted(async () => {
  try {
    const [r1, r2] = await Promise.all([
      api.get('/kelas', { params: { per_page: 100 } }),
      api.get('/instruktur', { params: { per_page: 100 } }),
    ])
    kelass.value = r1.data.data
    instrukturs.value = r2.data.data
  } catch {
    /* the selects stay empty */
  }
})

const update = () =>
  submit('put', `/jadwalUmum/${id}`, 'Berhasil Edit Jadwal!', 'mo.jadwalUmum.index')
</script>
