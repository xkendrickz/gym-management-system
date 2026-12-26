<template>
  <div class="page-header">
    <h1 class="page-title">Tambah kelas</h1>
    <p class="page-subtitle">Kelas baru bisa langsung dipakai di jadwal umum.</p>
  </div>

  <v-card class="form-card">
    <v-card-text class="pa-6">
      <form @submit.prevent="store">
        <div class="form-grid">
          <div>
            <label class="field-label" for="f-nama-kelas">Nama kelas</label>
            <v-text-field
              id="f-nama-kelas"
              v-model="form.nama_kelas"
              placeholder="Contoh: Yoga, Zumba, Body Combat"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.nama_kelas"
            />
          </div>
          <div>
            <label class="field-label" for="f-tarif-rp">Tarif (Rp)</label>
            <v-text-field
              id="f-tarif-rp"
              v-model="form.tarif"
              type="number"
              placeholder="Contoh: 50000"
              variant="outlined"
              density="comfortable"
              prefix="Rp"
              :error-messages="errors.tarif"
            />
          </div>
        </div>
        <v-divider class="my-6" />
        <div class="form-actions">
          <v-btn
            variant="outlined"
            color="muted"
            rounded="lg"
            @click="kembaliKe(router, 'admin.kelas.index')"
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
import { kelas } from '@/api'
import { useRouter } from 'vue-router'
import { useForm } from '@/composables/useForm'
import { kembaliKe } from '@/lib/kembali'

const router = useRouter()

const { form, errors, loading, submit } = useForm({
  nama_kelas: '',
  tarif: '',
})

const store = () => submit(() => kelas.create(form), 'Kelas ditambahkan.', 'admin.kelas.index')
</script>
