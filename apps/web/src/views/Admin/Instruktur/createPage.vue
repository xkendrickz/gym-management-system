<template>
  <div class="page-header">
    <h1 class="page-title">Tambah instruktur</h1>
    <p class="page-subtitle">Instruktur baru bisa langsung dipilih di jadwal.</p>
  </div>

  <v-card class="form-card">
    <v-card-text class="pa-6">
      <form @submit.prevent="store">
        <div class="form-grid">
          <div>
            <label class="field-label" for="f-nama-instruktur">Nama instruktur</label>
            <v-text-field
              id="f-nama-instruktur"
              v-model="form.nama_instruktur"
              placeholder="Masukkan nama instruktur"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.nama_instruktur"
            />
          </div>
          <div>
            <label class="field-label" for="f-tanggal-lahir">Tanggal lahir</label>
            <v-text-field
              id="f-tanggal-lahir"
              v-model="form.tanggal_lahir"
              type="date"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.tanggal_lahir"
            />
          </div>
          <div>
            <label class="field-label" for="f-username">Username</label>
            <v-text-field
              id="f-username"
              v-model="form.username"
              placeholder="Masukkan username"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.username"
            />
          </div>
          <div>
            <label class="field-label" for="f-password">Password</label>
            <v-text-field
              id="f-password"
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              placeholder="Masukkan password"
              variant="outlined"
              density="comfortable"
              :append-inner-icon="showPassword ? 'mdi-eye-off' : 'mdi-eye'"
              @click:append-inner="showPassword = !showPassword"
              :error-messages="errors.password"
            />
          </div>
        </div>
        <v-divider class="my-6" />
        <div class="form-actions">
          <v-btn
            variant="outlined"
            color="muted"
            rounded="lg"
            @click="kembaliKe(router, 'admin.instruktur.index')"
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
import { instruktur } from '@/api'
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useForm } from '@/composables/useForm'
import { kembaliKe } from '@/lib/kembali'

const router = useRouter()
const showPassword = ref(false)

const { form, errors, loading, submit } = useForm({
  nama_instruktur: '',
  tanggal_lahir: '',
  username: '',
  password: '',
})

const store = () =>
  submit(() => instruktur.create(form), 'Instruktur ditambahkan.', 'admin.instruktur.index')
</script>
