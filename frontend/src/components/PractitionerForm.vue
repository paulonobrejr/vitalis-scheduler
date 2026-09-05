<script setup lang="ts">
import { ref } from 'vue'
import type { Availability } from '../types/api'

defineProps<{ disabled?: boolean }>()

const emit = defineEmits<{
  submit: [payload: { name: string; specialty: string; availabilities: Availability[] }]
}>()

const WEEKDAYS = [
  { value: 1, label: 'Monday' },
  { value: 2, label: 'Tuesday' },
  { value: 3, label: 'Wednesday' },
  { value: 4, label: 'Thursday' },
  { value: 5, label: 'Friday' },
  { value: 6, label: 'Saturday' },
  { value: 0, label: 'Sunday' },
]

const name = ref('')
const specialty = ref('')
const availabilities = ref<Availability[]>([{ weekday: 1, starts_at: '08:00', ends_at: '18:00' }])
const error = ref('')

function addAvailability() {
  availabilities.value.push({ weekday: 1, starts_at: '08:00', ends_at: '18:00' })
}

function removeAvailability(index: number) {
  if (availabilities.value.length <= 1) return
  availabilities.value.splice(index, 1)
}

function submit() {
  error.value = ''

  if (!name.value || !specialty.value) {
    error.value = 'Fill in name and specialty.'
    return
  }

  if (availabilities.value.some((a) => a.ends_at <= a.starts_at)) {
    error.value = 'The end time must be after the start time in each availability window.'
    return
  }

  emit('submit', { name: name.value, specialty: specialty.value, availabilities: availabilities.value })
}
</script>

<template>
  <form class="form" @submit.prevent="submit">
    <label class="field">
      Name
      <input v-model="name" type="text" :disabled="disabled" />
    </label>

    <label class="field">
      Specialty
      <input v-model="specialty" type="text" :disabled="disabled" />
    </label>

    <div class="availabilities">
      <p class="section-label">Weekly availability</p>
      <div v-for="(availability, index) in availabilities" :key="index" class="availability-row">
        <select v-model.number="availability.weekday" :disabled="disabled">
          <option v-for="day in WEEKDAYS" :key="day.value" :value="day.value">{{ day.label }}</option>
        </select>
        <input v-model="availability.starts_at" type="time" :disabled="disabled" />
        <input v-model="availability.ends_at" type="time" :disabled="disabled" />
        <button
          type="button"
          class="btn-remove"
          :disabled="disabled || availabilities.length <= 1"
          @click="removeAvailability(index)"
        >
          ×
        </button>
      </div>
      <button type="button" class="btn-secondary" :disabled="disabled" @click="addAvailability">
        + Add time slot
      </button>
    </div>

    <p v-if="error" class="error">{{ error }}</p>

    <button class="btn-primary" type="submit" :disabled="disabled">
      {{ disabled ? 'Saving…' : '+ Register practitioner' }}
    </button>
  </form>
</template>

<style scoped>
.form {
  display: flex;
  flex-direction: column;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 4px;
  font-size: 13.5px;
  font-weight: 600;
  color: var(--text);
  margin-bottom: 12px;
}

.field input {
  border: 1px solid var(--border);
  border-radius: 8px;
  padding: 8px;
  font-weight: 400;
  background: var(--bg);
  color: var(--text);
}

.availabilities {
  margin-bottom: 12px;
}

.section-label {
  font-size: 13.5px;
  font-weight: 600;
  color: var(--text);
  margin: 0 0 8px;
}

.availability-row {
  display: flex;
  gap: 6px;
  margin-bottom: 8px;
}

.availability-row select,
.availability-row input {
  border: 1px solid var(--border);
  border-radius: 8px;
  padding: 7px;
  background: var(--bg);
  color: var(--text);
  font-size: 13px;
}

.availability-row select {
  flex: 1.4;
}

.availability-row input {
  flex: 1;
}

.btn-remove {
  border: 1px solid var(--border);
  border-radius: 8px;
  background: var(--bg);
  color: var(--text-muted);
  width: 32px;
  font-size: 16px;
  line-height: 1;
}

.btn-remove:disabled {
  opacity: 0.4;
}

.error {
  color: var(--danger);
  font-size: 13px;
  margin: 0 0 12px;
}

.btn-secondary,
.btn-primary {
  border-radius: 8px;
  padding: 8px 14px;
  font-weight: 600;
  font-size: 13.5px;
  border: 1px solid var(--border);
  align-self: flex-start;
}

.btn-secondary {
  background: var(--bg);
  color: var(--text);
  margin-bottom: 12px;
}

.btn-primary {
  background: var(--accent);
  color: white;
  border-color: var(--accent);
}

.btn-primary:disabled,
.btn-secondary:disabled {
  opacity: 0.6;
}
</style>
