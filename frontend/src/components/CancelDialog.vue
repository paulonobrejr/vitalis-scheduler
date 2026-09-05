<script setup lang="ts">
import { ref } from 'vue'
import type { Appointment } from '../types/api'
import { useDialogA11y } from '../composables/useDialogA11y'

const props = defineProps<{
  appointment: Appointment
}>()

const emit = defineEmits<{
  confirm: [initiator: 'patient' | 'clinic', reason: string]
  close: []
}>()

useDialogA11y(() => emit('close'))

const initiator = ref<'patient' | 'clinic'>('patient')
const reason = ref('')
const error = ref('')

function submit() {
  if (reason.value.trim().length < 3) {
    error.value = 'Describe the cancellation reason (minimum 3 characters).'
    return
  }
  emit('confirm', initiator.value, reason.value.trim())
}
</script>

<template>
  <div class="dialog-overlay" @click.self="emit('close')">
    <div
      ref="dialog"
      class="dialog-panel"
      role="dialog"
      aria-modal="true"
      aria-labelledby="cancel-dialog-title"
      tabindex="-1"
    >
      <span class="dialog-icon" aria-hidden="true">✕</span>
      <h3 id="cancel-dialog-title">Cancel appointment</h3>
      <p class="subtitle">
        {{ props.appointment.patient.name }} with {{ props.appointment.practitioner.name }}
      </p>

      <label class="field">
        Who is cancelling?
        <select v-model="initiator">
          <option value="patient">Patient</option>
          <option value="clinic">Clinic</option>
        </select>
      </label>

      <label class="field">
        Reason
        <textarea v-model="reason" rows="3" placeholder="Explain the cancellation reason" />
      </label>

      <p v-if="error" class="error">{{ error }}</p>

      <footer class="dialog-actions">
        <button class="btn btn-secondary" @click="emit('close')">Back</button>
        <button class="btn btn-danger" @click="submit">Confirm cancellation</button>
      </footer>
    </div>
  </div>
</template>

<style scoped>
.subtitle {
  color: var(--text-muted);
  font-size: 13.5px;
  margin: 4px 0 16px;
}
</style>
