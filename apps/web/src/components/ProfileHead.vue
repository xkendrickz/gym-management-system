<template>
  <div class="profile-head">
    <div class="avatar" aria-hidden="true">{{ initials }}</div>
    <div style="min-width: 0">
      <p class="name cond">{{ name }}</p>
      <slot>
        <p class="app-card-meta">{{ role }}</p>
      </slot>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'

// The name and initials at the top of a profile screen
const props = defineProps<{ name: string; role?: string }>()

const initials = computed(() =>
  props.name
    .split(' ')
    .map((n) => n[0])
    .join('')
    .slice(0, 2)
    .toUpperCase(),
)
</script>

<style scoped>
.profile-head {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 4px 0;
}

.avatar {
  width: 64px;
  height: 64px;
  flex-shrink: 0;
  border-radius: 50%;
  background: rgb(var(--v-theme-primary));
  color: rgb(var(--v-theme-on-primary));
  display: grid;
  place-items: center;
  font-weight: 800;
  font-size: 1.375rem;
}

.name {
  font-size: 1.75rem;
  font-weight: 800;
  line-height: 1.05;
  margin: 0 0 4px;
}
</style>
