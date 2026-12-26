<template>
  <div class="page-header">
    <h1 class="page-title">Tambah jadwal umum</h1>
    <p class="page-subtitle">Kelas ini akan muncul setiap minggu di hari dan jam yang sama.</p>
  </div>

  <v-card class="form-card">
    <v-card-text class="pa-6">
      <form @submit.prevent="store">
        <div class="form-grid">
          <div>
            <label class="field-label" for="f-hari">Hari</label>
            <v-select
              id="f-hari"
              v-model="form.hari"
              :items="HARI"
              placeholder="Pilih hari"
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
              placeholder="Pilih kelas"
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
              placeholder="Pilih instruktur"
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
import type { Instruktur, Kelas } from '@/api/types'
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useToast } from 'vue-toastification'
import { useForm } from '@/composables/useForm'
import { HARI } from '@/lib/hari'

const router = useRouter()
const toast = useToast()
const kelass = ref<Kelas[]>([])
const instrukturs = ref<Instruktur[]>([])

const { form, errors, loading, submit } = useForm({
  hari: null as string | null,
  id_kelas: null as number | null,
  id_instruktur: null as number | null,
  jam: '',
})

onMounted(async () => {
  try {
    const [r1, r2] = await Promise.all([kelas.all(), instruktur.all()])
    kelass.value = r1
    instrukturs.value = r2
  } catch {
    toast.error('Gagal memuat data.', { timeout: 2000 })
  }
})

const store = () =>
  submit(() => jadwalUmum.create(form), 'Jadwal ditambahkan.', 'mo.jadwalUmum.index')
</script>
