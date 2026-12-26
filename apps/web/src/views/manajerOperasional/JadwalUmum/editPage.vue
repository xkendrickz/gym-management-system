<template>
  <div class="page-header">
    <h1 class="page-title">Ubah jadwal umum</h1>
    <p class="page-subtitle">
      Ubah hari, jam, kelas atau instruktur. Jadwal harian yang sudah dibuat tidak ikut berubah,
      jadi hari yang baru berlaku setelah kelas yang sudah dibuat selesai atau diliburkan.
    </p>
  </div>

  <v-card class="form-card">
    <v-card-text class="pa-6">
      <div v-if="fetchLoading" class="d-flex justify-center pa-8">
        <v-progress-circular indeterminate color="primary" />
      </div>
      <form v-else @submit.prevent="update">
        <div class="form-grid">
          <div>
            <label class="field-label" for="f-hari">Hari</label>
            <v-select
              id="f-hari"
              v-model="form.hari"
              :items="HARI"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.hari"
            />
          </div>
          <div>
            <label class="field-label" for="f-kelas">Kelas</label>
            <v-select
              id="f-kelas"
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
            <label class="field-label" for="f-instruktur">Instruktur</label>
            <v-select
              id="f-instruktur"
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
            <label class="field-label" for="f-jam">Jam</label>
            <v-text-field
              id="f-jam"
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
            color="muted"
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
import { instruktur, jadwalUmum, kelas } from '@/api'
import { ref, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useForm } from '@/composables/useForm'
import type { Instruktur, Kelas } from '@/api/types'
import { HARI } from '@/lib/hari'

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

fetchData(
  () => jadwalUmum.get(String(id)),
  (data) => ({
    hari: data.hari,
    jam: String(data.jam).slice(0, 5),
    id_kelas: data.id_kelas,
    id_instruktur: data.id_instruktur,
  }),
)

onMounted(async () => {
  try {
    const [r1, r2] = await Promise.all([kelas.all(), instruktur.all()])
    kelass.value = r1
    instrukturs.value = r2
  } catch {
    /* the selects stay empty */
  }
})

const update = () =>
  submit(() => jadwalUmum.update(String(id), form), 'Jadwal diperbarui.', 'mo.jadwalUmum.index')
</script>
