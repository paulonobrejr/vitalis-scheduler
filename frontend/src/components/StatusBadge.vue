<script setup lang="ts">
import { computed } from 'vue'
import type { AppointmentStatusValue } from '../types/api'
import { useStatusPresentation } from '../composables/useStatusPresentation'

const props = defineProps<{
  status: AppointmentStatusValue
  label: string
}>()

const { colorFor, iconFor } = useStatusPresentation()

const color = computed(() => colorFor(props.status))
const icon = computed(() => iconFor(props.status))
</script>

<template>
  <span class="status-badge" :style="{ '--badge-color': color }">
    <span aria-hidden="true">{{ icon }}</span>
    {{ label }}
  </span>
</template>

<style scoped>
.status-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 3px 10px;
  border-radius: var(--radius-pill);
  font-size: 12.5px;
  font-weight: 700;
  color: var(--badge-color);
  background: color-mix(in srgb, var(--badge-color) 14%, transparent);
  border: 1px solid color-mix(in srgb, var(--badge-color) 35%, transparent);
  white-space: nowrap;
}
</style>
