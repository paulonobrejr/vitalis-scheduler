<script setup lang="ts">
import { computed } from 'vue'
import type { Appointment, AppointmentStatusValue } from '../types/api'
import StatusBadge from './StatusBadge.vue'

const props = defineProps<{
  appointment: Appointment
}>()

const emit = defineEmits<{
  transition: [status: AppointmentStatusValue]
}>()

const formattedDate = computed(() => {
  const date = new Date(props.appointment.scheduled_at)
  return date.toLocaleString('pt-BR', {
    weekday: 'short',
    day: '2-digit',
    month: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  })
})
</script>

<template>
  <article class="card">
    <header class="card-header">
      <StatusBadge :status="appointment.status" :label="appointment.status_label" />
      <span class="datetime">{{ formattedDate }}</span>
    </header>

    <p class="patient-name">{{ appointment.patient.name }}</p>
    <p class="practitioner">{{ appointment.practitioner.name }} · {{ appointment.practitioner.specialty }}</p>

    <p v-if="appointment.status === 'cancelled'" class="meta">
      Cancelada {{ appointment.cancellation_initiator === 'patient' ? 'pelo paciente' : 'pela clínica' }}
      <strong v-if="appointment.is_late_cancellation" class="late-tag">· em cima da hora</strong>
      <br />
      <span v-if="appointment.cancellation_reason">Motivo: {{ appointment.cancellation_reason }}</span>
    </p>

    <p v-if="appointment.rescheduled_to_id" class="meta">
      Remarcada → nova consulta #{{ appointment.rescheduled_to_id }}
    </p>

    <footer v-if="appointment.available_transitions.length" class="actions">
      <button
        v-for="transition in appointment.available_transitions"
        :key="transition.value"
        class="action-btn"
        :class="`action-${transition.value}`"
        @click="emit('transition', transition.value)"
      >
        {{ transition.label }}
      </button>
    </footer>
  </article>
</template>

<style scoped>
.card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 12px;
  box-shadow: var(--shadow);
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 8px;
}

.datetime {
  font-size: 12.5px;
  color: var(--text-muted);
  white-space: nowrap;
}

.patient-name {
  font-weight: 600;
  color: var(--text-h);
  margin: 2px 0 0;
}

.practitioner {
  font-size: 13px;
  color: var(--text-muted);
  margin: 0;
}

.meta {
  font-size: 12.5px;
  color: var(--text-muted);
  margin: 4px 0 0;
}

.late-tag {
  color: var(--danger);
}

.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: 8px;
}

.action-btn {
  border: 1px solid var(--border);
  background: var(--bg);
  color: var(--text);
  border-radius: 6px;
  padding: 5px 10px;
  font-size: 12.5px;
  font-weight: 600;
  transition: background 0.15s;
}

.action-btn:hover {
  background: var(--accent-bg);
}

.action-confirmed,
.action-completed {
  border-color: var(--status-completed);
  color: var(--status-completed);
}

.action-cancelled {
  border-color: var(--status-cancelled);
  color: var(--status-cancelled);
}

.action-no_show {
  border-color: var(--status-no_show);
  color: var(--status-no_show);
}
</style>
