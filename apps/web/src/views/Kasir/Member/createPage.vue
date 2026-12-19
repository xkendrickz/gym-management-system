<template>
  <div class="page-header">
    <h1 class="page-title">Member baru</h1>
    <p class="page-subtitle">Daftarkan member baru.</p>
  </div>

  <v-card class="form-card">
    <v-card-text class="pa-6">
      <form @submit.prevent="store">
        <div class="form-grid">
          <div>
            <label class="field-label" for="f-nama-member">Nama member</label>
            <v-text-field
              id="f-nama-member"
              v-model="form.nama_member"
              placeholder="Masukkan nama member"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.nama_member"
            />
          </div>

          <div>
            <label class="field-label" for="f-email">Email</label>
            <v-text-field
              id="f-email"
              v-model="form.email"
              type="email"
              placeholder="Masukkan email"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.email"
            />
          </div>

          <div>
            <label class="field-label" for="f-telepon">Telepon</label>
            <v-text-field
              id="f-telepon"
              v-model="form.telepon"
              placeholder="Masukkan nomor telepon"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.telepon"
            />
          </div>

          <div>
            <label class="field-label" for="f-alamat">Alamat</label>
            <v-text-field
              id="f-alamat"
              v-model="form.alamat"
              placeholder="Masukkan alamat"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.alamat"
            />
          </div>

          <div>
            <label class="field-label" for="f-status">Status</label>
            <v-select
              id="f-status"
              v-model="form.status"
              :items="['aktif', 'tidak aktif']"
              placeholder="Pilih status"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.status"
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
            <label class="field-label" for="f-tanggal-pendaftaran">Tanggal pendaftaran</label>
            <v-text-field
              id="f-tanggal-pendaftaran"
              v-model="form.tanggal_daftar"
              type="date"
              variant="outlined"
              density="comfortable"
              :error-messages="errors.tanggal_daftar"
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
            @click="router.push({ name: 'kasir.member.index' })"
          >
            Batal
          </v-btn>
          <v-btn type="submit" :loading="loading" rounded="lg" class="save-btn">
            <v-icon start>mdi-content-save</v-icon>
            Simpan
          </v-btn>
        </div>
      </form>
    </v-card-text>
  </v-card>
</template>

<script setup lang="ts">
import { member } from '@/api'
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useForm } from '@/composables/useForm'

const router = useRouter()
const showPassword = ref(false)

const { form, errors, loading, submit } = useForm({
  nama_member: '',
  email: '',
  telepon: '',
  alamat: '',
  status: '',
  tanggal_lahir: '',
  tanggal_daftar: '',
  username: '',
  password: '',
})

const store = () => submit(() => member.create(form), 'Member terdaftar.', 'kasir.member.index')
</script>
