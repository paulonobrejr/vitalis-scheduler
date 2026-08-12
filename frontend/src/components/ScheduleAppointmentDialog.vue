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
  <div class="dialog-overlay" @click.self="emit('close')">
    <div
      ref="dialog"
      class="dialog-panel"
      role="dialog"
      aria-modal="true"
      aria-labelledby="schedule-dialog-title"
      tabindex="-1"
    >
      <span class="dialog-icon" aria-hidden="true">+</span>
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
        <button class="btn btn-secondary" @click="emit('close')">Cancelar</button>
        <button class="btn btn-primary" @click="submit">Agendar</button>
      </footer>
    </div>
  </div>
</template>
