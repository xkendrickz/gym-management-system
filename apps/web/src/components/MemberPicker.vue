<template>
  <v-autocomplete
    v-model="model"
    :items="items"
    :loading="loading"
    item-title="label"
    item-value="id_member"
    placeholder="Ketik nama atau nomor member"
    variant="outlined"
    density="comfortable"
    no-filter
    :error-messages="errorMessages"
    no-data-text="Member tidak ditemukan"
    @update:search="onSearch"
  />
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { member } from '@/api'
import type { Member } from '@/api/types'

// The member list is paginated, so pick a member by searching the API
defineProps<{ errorMessages?: string | string[] }>()
const model = defineModel<number | string | null>()

const items = ref<(Member & { label: string })[]>([])
const loading = ref(false)
let timer: ReturnType<typeof setTimeout> | undefined

async function load(search = '') {
  loading.value = true
  try {
    const { items: found } = await member.list({ search: search || undefined, per_page: 20 })
    // Keep the picked member in the list, or the field shows their id instead of their name
    const picked = items.value.find((m) => m.id_member === model.value)
    items.value = found.map((m) => ({ ...m, label: `${m.member_id} · ${m.nama_member}` }))
    if (picked && !found.some((m) => m.id_member === picked.id_member)) items.value.push(picked)
  } catch {
    items.value = []
  } finally {
    loading.value = false
  }
}

function onSearch(search: string) {
  clearTimeout(timer)
  // Picking a member puts their label in the field; searching for it finds nobody
  if (items.value.some((m) => m.label === search)) return
  timer = setTimeout(() => load(search), 300)
}

onMounted(() => load())
</script>
