<script setup lang="ts">
import { ref } from 'vue'
import type { Appointment } from '../types/api'
import { useDialogA11y } from '../composables/useDialogA11y'

const props = defineProps<{
  appointment: Appointment
}>()

const emit = defineEmits<{
  confirm: [scheduledAt: string]
  close: []
}>()

useDialogA11y(() => emit('close'))

const newDateTime = ref('')
const error = ref('')

function submit() {
  if (!newDateTime.value) {
    error.value = 'Escolha a nova data e horário.'
    return
  }
  emit('confirm', new Date(newDateTime.value).toISOString())
}
</script>

<template>
  <div class="overlay" @click.self="emit('close')">
    <div
      ref="dialog"
      class="dialog"
      role="dialog"
      aria-modal="true"
      aria-labelledby="reschedule-dialog-title"
      tabindex="-1"
    >
      <h3 id="reschedule-dialog-title">Remarcar consulta</h3>
      <p class="subtitle">
        {{ props.appointment.patient.name }} com {{ props.appointment.practitioner.name }}
      </p>
      <p class="hint">
        A consulta atual será preservada no histórico e vinculada à nova consulta criada.
      </p>

      <label class="field">
        Novo horário
        <input v-model="newDateTime" type="datetime-local" />
      </label>

      <p v-if="error" class="error">{{ error }}</p>

      <footer class="dialog-actions">
        <button class="btn-secondary" @click="emit('close')">Voltar</button>
        <button class="btn-primary" @click="submit">Remarcar</button>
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
  margin: 4px 0 4px;
}

.hint {
  font-size: 12.5px;
  color: var(--text-muted);
  margin: 0 0 16px;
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
.btn-primary {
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

.btn-primary {
  background: var(--accent);
  color: white;
  border-color: var(--accent);
}
</style>
