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
  <div class="dialog-overlay" @click.self="emit('close')">
    <div
      ref="dialog"
      class="dialog-panel"
      role="dialog"
      aria-modal="true"
      aria-labelledby="reschedule-dialog-title"
      tabindex="-1"
    >
      <span class="dialog-icon" aria-hidden="true">↻</span>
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
        <button class="btn btn-secondary" @click="emit('close')">Voltar</button>
        <button class="btn btn-primary" @click="submit">Remarcar</button>
      </footer>
    </div>
  </div>
</template>

<style scoped>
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
</style>
