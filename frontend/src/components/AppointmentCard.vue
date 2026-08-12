<script setup lang="ts">
import { computed } from 'vue'
import type { Appointment, AppointmentStatusValue } from '../types/api'
import StatusBadge from './StatusBadge.vue'
import { useStatusPresentation } from '../composables/useStatusPresentation'

const props = defineProps<{
  appointment: Appointment
}>()

const emit = defineEmits<{
  transition: [status: AppointmentStatusValue]
}>()

const { colorFor } = useStatusPresentation()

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

const accentColor = computed(() => colorFor(props.appointment.status))

const patientInitials = computed(() => {
  const parts = props.appointment.patient.name.trim().split(/\s+/)
  const first = parts[0]?.[0] ?? ''
  const last = parts.length > 1 ? parts[parts.length - 1][0] : ''
  return (first + last).toUpperCase()
})
</script>

<template>
  <article class="card" :style="{ '--accent-color': accentColor }">
    <header class="card-header">
      <StatusBadge :status="appointment.status" :label="appointment.status_label" />
      <span class="datetime">{{ formattedDate }}</span>
    </header>

    <div class="patient-row">
      <span class="avatar" aria-hidden="true">{{ patientInitials }}</span>
      <div>
        <p class="patient-name">{{ appointment.patient.name }}</p>
        <p class="practitioner">{{ appointment.practitioner.name }} · {{ appointment.practitioner.specialty }}</p>
      </div>
    </div>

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
  border-left: 4px solid var(--accent-color);
  border-radius: var(--radius-md);
  padding: 14px;
  box-shadow: var(--shadow);
  display: flex;
  flex-direction: column;
  gap: 8px;
  cursor: grab;
  transition: transform 0.15s, box-shadow 0.15s;
}

.card:hover {
  transform: translateY(-2px);
}

.card:active {
  cursor: grabbing;
}

/*
 * O SortableJS (modo forceFallback) clona o card e move o clone via
 * transform a cada movimento do mouse. Sem isso, a transition acima
 * suaviza cada atualização de posição em 150ms, fazendo o card "atrasar"
 * em relação ao cursor e parecer pesado/lento para arrastar entre colunas.
 */
.card.sortable-fallback,
.card.sortable-drag,
.card.sortable-chosen {
  transition: none !important;
}

.card-ghost {
  opacity: 0.4;
  border-style: dashed;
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

.patient-row {
  display: flex;
  align-items: center;
  gap: 10px;
}

.avatar {
  width: 34px;
  height: 34px;
  flex-shrink: 0;
  border-radius: var(--radius-pill);
  background: color-mix(in srgb, var(--accent-color) 18%, var(--surface-tint));
  color: var(--accent-color);
  font-size: 12.5px;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
}

.patient-name {
  font-weight: 700;
  color: var(--text-h);
  margin: 0;
}

.practitioner {
  font-size: 13px;
  color: var(--text-muted);
  margin: 1px 0 0;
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
  margin-top: 6px;
}

.action-btn {
  border: 1px solid var(--border);
  background: var(--bg);
  color: var(--text);
  border-radius: var(--radius-pill);
  padding: 6px 13px;
  font-size: 12.5px;
  font-weight: 700;
  transition: background 0.15s, transform 0.15s;
}

.action-btn:hover {
  background: var(--accent-bg);
  transform: translateY(-1px);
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
