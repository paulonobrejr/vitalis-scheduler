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
  <div class="overlay" @click.self="emit('close')">
    <div
      ref="dialog"
      class="dialog"
      role="dialog"
      aria-modal="true"
      aria-labelledby="cancel-dialog-title"
      tabindex="-1"
    >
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
        <button class="btn-secondary" @click="emit('close')">Voltar</button>
        <button class="btn-danger" @click="submit">Confirmar cancelamento</button>
      </footer>
    </div>
  </div>
</template>

<style scoped>
.overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.45);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 50;
  padding: 16px;
}

.dialog {
  background: var(--surface);
  border-radius: 12px;
  padding: 20px;
  width: 100%;
  max-width: 420px;
  box-shadow: var(--shadow);
}

.subtitle {
  color: var(--text-muted);
  font-size: 13.5px;
  margin: 4px 0 16px;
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

.field select,
.field textarea {
  border: 1px solid var(--border);
  border-radius: 8px;
  padding: 8px;
  font-weight: 400;
  background: var(--bg);
  color: var(--text);
  resize: vertical;
}

.error {
  color: var(--danger);
  font-size: 13px;
  margin: 0 0 12px;
}

.dialog-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}

.btn-secondary,
.btn-danger {
  border-radius: 8px;
  padding: 8px 14px;
  font-weight: 600;
  font-size: 13.5px;
  border: 1px solid var(--border);
}

.btn-secondary {
  background: var(--bg);
  color: var(--text);
}

.btn-danger {
  background: var(--danger);
  color: white;
  border-color: var(--danger);
}
</style>
