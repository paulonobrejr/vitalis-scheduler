<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import type { Appointment } from '../types/api'
import { useDialogA11y } from '../composables/useDialogA11y'
import { useDirectoryStore } from '../stores/directory'
import PractitionerAvailabilityPicker from './PractitionerAvailabilityPicker.vue'

const props = defineProps<{
  appointment: Appointment
}>()

const emit = defineEmits<{
  confirm: [scheduledAt: string]
  close: []
}>()

useDialogA11y(() => emit('close'))

const directory = useDirectoryStore()

const newScheduledAt = ref('')
const isTimeValid = ref(false)
const error = ref('')

onMounted(() => {
  directory.ensureLoaded()
})

// O agendamento embutido nao carrega as disponibilidades do profissional
// (AppointmentController nao faz eager load disso) - busca no directory,
// que ja carrega practitioner.availabilities por completo.
const practitionerAvailabilities = computed(
  () => directory.practitioners.find((p) => p.id === props.appointment.practitioner.id)?.availabilities ?? [],
)

function handleAvailabilityChange(payload: { scheduledAt: string; valid: boolean }) {
  newScheduledAt.value = payload.scheduledAt
  isTimeValid.value = payload.valid
}

function submit() {
  if (!newScheduledAt.value) {
    error.value = 'Escolha a nova data e horário.'
    return
  }
  if (!isTimeValid.value) {
    error.value = 'Escolha um horário dentro da disponibilidade do profissional.'
    return
  }
  emit('confirm', newScheduledAt.value)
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

      <PractitionerAvailabilityPicker :availabilities="practitionerAvailabilities" @change="handleAvailabilityChange" />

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
