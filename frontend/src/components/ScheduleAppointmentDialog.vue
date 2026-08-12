<script setup lang="ts">
import { computed, ref, onMounted } from 'vue'
import { useDirectoryStore } from '../stores/directory'
import { useDialogA11y } from '../composables/useDialogA11y'
import PractitionerAvailabilityPicker from './PractitionerAvailabilityPicker.vue'

const emit = defineEmits<{
  confirm: [payload: { patient_id: number; practitioner_id: number; scheduled_at: string }]
  close: []
}>()

useDialogA11y(() => emit('close'))

const directory = useDirectoryStore()

const patientId = ref<number | null>(null)
const practitionerId = ref<number | null>(null)
const scheduledAt = ref('')
const isTimeValid = ref(false)
const error = ref('')

onMounted(() => {
  directory.ensureLoaded()
})

const selectedPractitioner = computed(
  () => directory.practitioners.find((p) => p.id === practitionerId.value) ?? null,
)

function handleAvailabilityChange(payload: { scheduledAt: string; valid: boolean }) {
  scheduledAt.value = payload.scheduledAt
  isTimeValid.value = payload.valid
}

function submit() {
  if (!patientId.value || !practitionerId.value || !scheduledAt.value) {
    error.value = 'Preencha paciente, profissional e horário.'
    return
  }

  if (!isTimeValid.value) {
    error.value = 'Escolha um horário dentro da disponibilidade do profissional.'
    return
  }

  emit('confirm', {
    patient_id: patientId.value,
    practitioner_id: practitionerId.value,
    scheduled_at: scheduledAt.value,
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

      <PractitionerAvailabilityPicker
        v-if="selectedPractitioner"
        :availabilities="selectedPractitioner.availabilities ?? []"
        :practitioner-name="selectedPractitioner.name"
        @change="handleAvailabilityChange"
      />
      <p v-else class="availability-placeholder">Selecione um profissional para ver os horários disponíveis.</p>

      <p v-if="error" class="error">{{ error }}</p>

      <footer class="dialog-actions">
        <button class="btn btn-secondary" @click="emit('close')">Cancelar</button>
        <button class="btn btn-primary" @click="submit">Agendar</button>
      </footer>
    </div>
  </div>
</template>

<style scoped>
.availability-placeholder {
  font-size: 12.5px;
  color: var(--text-muted);
  margin: -4px 0 14px;
}
</style>
