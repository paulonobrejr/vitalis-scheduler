<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useDirectoryStore } from '../stores/directory'
import { useDialogA11y } from '../composables/useDialogA11y'

const emit = defineEmits<{
  confirm: [payload: { patient_id: number; practitioner_id: number; scheduled_at: string }]
  close: []
}>()

useDialogA11y(() => emit('close'))

const directory = useDirectoryStore()

const patientId = ref<number | null>(null)
const practitionerId = ref<number | null>(null)
const dateTime = ref('')
const error = ref('')

onMounted(() => {
  directory.ensureLoaded()
})

function submit() {
  if (!patientId.value || !practitionerId.value || !dateTime.value) {
    error.value = 'Preencha paciente, profissional e horário.'
    return
  }

  emit('confirm', {
    patient_id: patientId.value,
    practitioner_id: practitionerId.value,
    scheduled_at: new Date(dateTime.value).toISOString(),
  })
}
</script>

<template>
  <div class="overlay" @click.self="emit('close')">
    <div
      ref="dialog"
      class="dialog"
      role="dialog"
      aria-modal="true"
      aria-labelledby="schedule-dialog-title"
      tabindex="-1"
    >
      <h3 id="schedule-dialog-title">Agendar consulta</h3>

      <label class="field">
        Paciente
        <select v-model="patientId">
          <option :value="null" disabled>Selecione um paciente</option>
          <option v-for="p in directory.patients" :key="p.id" :value="p.id">{{ p.name }}</option>
        </select>
      </label>

      <label class="field">
        Profissional
        <select v-model="practitionerId">
          <option :value="null" disabled>Selecione um profissional</option>
          <option v-for="p in directory.practitioners" :key="p.id" :value="p.id">
            {{ p.name }} · {{ p.specialty }}
          </option>
        </select>
      </label>

      <label class="field">
        Data e horário
        <input v-model="dateTime" type="datetime-local" />
      </label>

      <p v-if="error" class="error">{{ error }}</p>

      <footer class="dialog-actions">
        <button class="btn-secondary" @click="emit('close')">Cancelar</button>
        <button class="btn-primary" @click="submit">Agendar</button>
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
