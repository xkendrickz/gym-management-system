<template>
  <div class="page-header">
    <h1 class="page-title">Ubah jadwal harian</h1>
    <p class="page-subtitle">
      Liburkan kelas atau ganti instrukturnya. Instruktur dan member yang booking diberi tahu di
      aplikasi.
    </p>
  </div>

  <v-card class="form-card">
    <v-card-text class="pa-6">
      <div v-if="fetchLoading" class="d-flex justify-center pa-8">
        <v-progress-circular indeterminate color="primary" />
      </div>
      <form v-else @submit.prevent="update">
        <div>
          <label class="field-label" for="f-status-kelas">Status kelas</label>
          <v-select
            id="f-status-kelas"
            v-model="form.status"
            :items="statusItems"
            placeholder="Pilih status"
            variant="outlined"
            density="comfortable"
            :error-messages="errors.status"
          />
        </div>
        <div v-if="form.status === 'Digantikan'" class="mt-4">
          <label class="field-label" for="f-instruktur-pengganti">Instruktur pengganti</label>
          <v-select
            id="f-instruktur-pengganti"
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
            color="muted"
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
import { instruktur, jadwalHarian } from '@/api'
import { ref, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useForm } from '@/composables/useForm'
import type { Instruktur } from '@/api/types'

const router = useRouter()
const route = useRoute()
const id = route.params.id
const statusItems = ['Normal', 'Libur', 'Digantikan']
const instrukturItems = ref<Instruktur[]>([])

const { form, errors, loading, fetchLoading, fetchData, submit } = useForm({
  status: '',
  id_instruktur_pengganti: null as number | null,
})

fetchData(
  () => jadwalHarian.get(String(id)),
  (data) => ({
    status: data.label_status ?? 'Normal',
    id_instruktur_pengganti: data.id_instruktur_pengganti ?? null,
  }),
)

onMounted(async () => {
  try {
    instrukturItems.value = await instruktur.all()
  } catch {
    /* the select stays empty */
  }
})

const update = () =>
  submit(() => jadwalHarian.update(String(id), form), 'Jadwal diperbarui.', 'mo.jadwalHarian.index')
</script>
