<script setup lang="ts">
import { computed } from 'vue'
import type { Appointment, AppointmentStatusValue } from '../types/api'
import StatusBadge from './StatusBadge.vue'
import { useStatusPresentation } from '../composables/useStatusPresentation'
import {
  appointmentDayKey,
  formatAppointmentDayLabel,
  formatAppointmentTime,
  rescheduleLinkLabel,
} from '../utils/appointmentFormatting'

const props = defineProps<{
  appointments: Appointment[]
}>()

const emit = defineEmits<{
  transition: [appointment: Appointment, status: AppointmentStatusValue]
}>()

const { colorFor } = useStatusPresentation()

// Janela de atendimento cadastrada para os profissionais é 08h-18h (ver
// Practitioner::hasAvailabilityFor() no backend), mas isso é hora local da
// clínica — o navegador pode exibir em outro fuso. Por isso a régua nunca é
// menor que 08h-17h, mas se estende para cobrir qualquer horário fora dessa
// janela em vez de simplesmente esconder a consulta.
function hourRange(appointments: Appointment[]) {
  const hours = appointments.map((a) => new Date(a.scheduled_at).getHours())
  const min = Math.min(8, ...hours)
  const max = Math.max(17, ...hours)
  return Array.from({ length: max - min + 1 }, (_, i) => i + min)
}

const days = computed(() => {
  const byDay = new Map<string, Appointment[]>()
  for (const appointment of props.appointments) {
    const key = appointmentDayKey(appointment.scheduled_at)
    const list = byDay.get(key) ?? []
    list.push(appointment)
    byDay.set(key, list)
  }

  return [...byDay.entries()]
    .sort(([a], [b]) => a.localeCompare(b))
    .map(([key, appointments]) => ({
      key,
      label: formatAppointmentDayLabel(appointments[0].scheduled_at),
      hours: hourRange(appointments).map((hour) => ({
        hour,
        appointments: appointments
          .filter((a) => new Date(a.scheduled_at).getHours() === hour)
          .sort((a, b) => a.scheduled_at.localeCompare(b.scheduled_at)),
      })),
    }))
})
</script>

<template>
  <div class="agenda">
    <p v-if="!days.length" class="empty-state">Nenhuma consulta ativa.</p>
    <section v-for="day in days" :key="day.key" class="agenda-day">
      <h3 class="agenda-day-title">{{ day.label }}</h3>
      <div class="agenda-timeline">
        <template v-for="slot in day.hours" :key="slot.hour">
          <div class="agenda-hour-label">{{ String(slot.hour).padStart(2, '0') }}h</div>
          <div class="agenda-hour-slot">
            <article
              v-for="appointment in slot.appointments"
              :key="appointment.id"
              class="agenda-item"
              :style="{ '--accent-color': colorFor(appointment.status) }"
            >
              <div class="agenda-item-header">
                <span class="agenda-item-time">{{ formatAppointmentTime(appointment.scheduled_at) }}</span>
                <StatusBadge :status="appointment.status" :label="appointment.status_label" />
              </div>
              <p class="agenda-item-people">
                {{ appointment.patient.name }} · {{ appointment.practitioner.name }}
              </p>
              <p v-if="rescheduleLinkLabel(appointment)" class="agenda-item-reschedule">
                {{ rescheduleLinkLabel(appointment) }}
              </p>
              <div v-if="appointment.available_transitions.length" class="actions">
                <button
                  v-for="transition in appointment.available_transitions"
                  :key="transition.value"
                  class="action-btn"
                  :class="`action-${transition.value}`"
                  @click="emit('transition', appointment, transition.value)"
                >
                  {{ transition.label }}
                </button>
              </div>
            </article>
          </div>
        </template>
      </div>
    </section>
  </div>
</template>

<style scoped>
.agenda {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.agenda-day {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  box-shadow: var(--shadow);
  padding: 16px;
}

.agenda-day-title {
  font-size: 14px;
  font-weight: 800;
  color: var(--text-h);
  margin: 0 0 12px;
}

.agenda-timeline {
  display: grid;
  grid-template-columns: 52px 1fr;
}

.agenda-hour-label {
  grid-column: 1;
  padding: 8px 8px 8px 0;
  font-size: 12px;
  font-weight: 600;
  color: var(--text-muted);
  border-top: 1px solid var(--border);
}

.agenda-hour-slot {
  grid-column: 2;
  padding: 8px 0;
  border-top: 1px solid var(--border);
  display: flex;
  flex-direction: column;
  gap: 8px;
  min-height: 20px;
}

.agenda-item {
  background: color-mix(in srgb, var(--accent-color) 6%, var(--surface));
  border-left: 3px solid var(--accent-color);
  border-radius: var(--radius-sm);
  padding: 8px 10px;
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.agenda-item-header {
  display: flex;
  align-items: center;
  gap: 8px;
}

.agenda-item-time {
  font-size: 12.5px;
  font-weight: 800;
  color: var(--text-h);
}

.agenda-item-people {
  font-size: 12.5px;
  color: var(--text-muted);
  margin: 0;
}

.agenda-item-reschedule {
  font-size: 11px;
  color: var(--text-muted);
  margin: 0;
}

.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: 2px;
}

.empty-state {
  color: var(--text-muted);
  font-size: 13px;
  text-align: center;
  padding: 24px 8px;
}
</style>
