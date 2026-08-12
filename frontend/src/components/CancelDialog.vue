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
    error.value = 'Descreva o motivo do cancelamento (mínimo 3 caracteres).'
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
      <h3 id="cancel-dialog-title">Cancelar consulta</h3>
      <p class="subtitle">
        {{ props.appointment.patient.name }} com {{ props.appointment.practitioner.name }}
      </p>

      <label class="field">
        Quem está cancelando?
        <select v-model="initiator">
          <option value="patient">Paciente</option>
          <option value="clinic">Clínica</option>
        </select>
      </label>

      <label class="field">
        Motivo
        <textarea v-model="reason" rows="3" placeholder="Explique o motivo do cancelamento" />
      </label>

      <p v-if="error" class="error">{{ error }}</p>

      <footer class="dialog-actions">
        <button class="btn btn-secondary" @click="emit('close')">Voltar</button>
        <button class="btn btn-danger" @click="submit">Confirmar cancelamento</button>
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
