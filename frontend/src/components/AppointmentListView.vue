<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, useTemplateRef, watch } from 'vue'
import type { Appointment, AppointmentStatusValue, StatusTransition } from '../types/api'
import StatusBadge from './StatusBadge.vue'
import { formatAppointmentDateTime, rescheduleLinkLabel } from '../utils/appointmentFormatting'

const props = defineProps<{
  appointments: Appointment[]
}>()

const emit = defineEmits<{
  transition: [appointment: Appointment, status: AppointmentStatusValue]
}>()

const sorted = computed(() => [...props.appointments].sort((a, b) => a.scheduled_at.localeCompare(b.scheduled_at)))

const openMenuId = ref<number | null>(null)
const pendingConfirmation = ref<{ appointment: Appointment; transition: StatusTransition } | null>(null)
const confirmDialog = useTemplateRef<HTMLElement>('confirmDialog')

function toggleMenu(id: number) {
  openMenuId.value = openMenuId.value === id ? null : id
}

function handleDocumentClick(event: MouseEvent) {
  if (openMenuId.value === null) return
  if (!(event.target as HTMLElement).closest('.actions-menu')) openMenuId.value = null
}

function handleKeydown(event: KeyboardEvent) {
  if (event.key !== 'Escape') return
  if (pendingConfirmation.value) pendingConfirmation.value = null
  else openMenuId.value = null
}

onMounted(() => {
  document.addEventListener('click', handleDocumentClick)
  document.addEventListener('keydown', handleKeydown)
})

onUnmounted(() => {
  document.removeEventListener('click', handleDocumentClick)
  document.removeEventListener('keydown', handleKeydown)
})

watch(pendingConfirmation, async (value) => {
  if (!value) return
  await nextTick()
  confirmDialog.value?.focus()
})

// Cancelamento e remarcação já abrem seus próprios diálogos (com motivo e
// nova data) no componente pai — só as transições diretas passam pelo modal
// de confirmação genérico daqui.
function selectTransition(appointment: Appointment, transition: StatusTransition) {
  openMenuId.value = null
  if (transition.value === 'cancelled' || transition.value === 'rescheduled') {
    emit('transition', appointment, transition.value)
    return
  }
  pendingConfirmation.value = { appointment, transition }
}

function confirmPending() {
  if (!pendingConfirmation.value) return
  emit('transition', pendingConfirmation.value.appointment, pendingConfirmation.value.transition.value)
  pendingConfirmation.value = null
}
</script>

<template>
  <div class="list-wrapper">
    <p v-if="!sorted.length" class="empty-state">Nenhuma consulta ativa.</p>
    <table v-else class="appointment-table">
      <thead>
        <tr>
          <th>Status</th>
          <th>Paciente</th>
          <th>Profissional</th>
          <th>Data e horário</th>
          <th>Ações</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="appointment in sorted" :key="appointment.id">
          <td>
            <StatusBadge :status="appointment.status" :label="appointment.status_label" />
            <p v-if="rescheduleLinkLabel(appointment)" class="reschedule-hint">{{ rescheduleLinkLabel(appointment) }}</p>
          </td>
          <td>{{ appointment.patient.name }}</td>
          <td>{{ appointment.practitioner.name }} · {{ appointment.practitioner.specialty }}</td>
          <td class="datetime">{{ formatAppointmentDateTime(appointment.scheduled_at) }}</td>
          <td>
            <div v-if="appointment.available_transitions.length" class="actions-menu">
              <button
                class="menu-trigger"
                type="button"
                aria-haspopup="true"
                :aria-expanded="openMenuId === appointment.id"
                aria-label="Mais ações"
                @click="toggleMenu(appointment.id)"
              >
                ⋯
              </button>
              <div v-if="openMenuId === appointment.id" class="menu-dropdown" role="menu">
                <button
                  v-for="transition in appointment.available_transitions"
                  :key="transition.value"
                  class="menu-item"
                  :class="`menu-item-${transition.value}`"
                  role="menuitem"
                  type="button"
                  @click="selectTransition(appointment, transition)"
                >
                  {{ transition.label }}
                </button>
              </div>
            </div>
            <span v-else class="no-actions">—</span>
          </td>
        </tr>
      </tbody>
    </table>

    <div v-if="pendingConfirmation" class="dialog-overlay" @click.self="pendingConfirmation = null">
      <div
        ref="confirmDialog"
        class="dialog-panel"
        role="dialog"
        aria-modal="true"
        aria-labelledby="confirm-status-title"
        tabindex="-1"
      >
        <span class="dialog-icon" aria-hidden="true">?</span>
        <h3 id="confirm-status-title">Confirmar alteração de status</h3>
        <p class="confirm-text">
          Mudar o status da consulta de <strong>{{ pendingConfirmation.appointment.patient.name }}</strong> para
          <strong>{{ pendingConfirmation.transition.label }}</strong>?
        </p>
        <footer class="dialog-actions">
          <button class="btn btn-secondary" @click="pendingConfirmation = null">Cancelar</button>
          <button class="btn btn-primary" @click="confirmPending">Confirmar</button>
        </footer>
      </div>
    </div>
  </div>
</template>

<style scoped>
.list-wrapper {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  box-shadow: var(--shadow);
}

.appointment-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13.5px;
}

.appointment-table th {
  text-align: left;
  padding: 12px 16px;
  font-size: 12px;
  font-weight: 700;
  color: var(--text-muted);
  text-transform: uppercase;
  letter-spacing: 0.03em;
  border-bottom: 1px solid var(--border);
  white-space: nowrap;
}

.appointment-table td {
  padding: 12px 16px;
  border-bottom: 1px solid var(--border);
  vertical-align: middle;
}

.appointment-table tbody tr:last-child td {
  border-bottom: none;
}

.appointment-table tbody tr:hover {
  background: var(--surface-tint);
}

.datetime {
  white-space: nowrap;
  color: var(--text-muted);
}

.actions-menu {
  position: relative;
  display: inline-block;
}

.menu-trigger {
  width: 32px;
  height: 32px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border: 1px solid var(--border);
  background: var(--bg);
  border-radius: var(--radius-pill);
  font-size: 16px;
  font-weight: 700;
  line-height: 1;
  color: var(--text-muted);
  transition: background 0.15s, color 0.15s;
}

.menu-trigger:hover {
  background: var(--surface-tint);
  color: var(--text);
}

.menu-dropdown {
  position: absolute;
  top: calc(100% + 4px);
  right: 0;
  min-width: 180px;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  box-shadow: var(--shadow);
  padding: 6px;
  display: flex;
  flex-direction: column;
  gap: 2px;
  z-index: 20;
}

.menu-item {
  text-align: left;
  padding: 8px 10px;
  border-radius: var(--radius-sm);
  border: none;
  background: transparent;
  font-size: 13px;
  font-weight: 600;
  color: var(--text);
  transition: background 0.15s;
}

.menu-item:hover {
  background: var(--surface-tint);
}

.menu-item-confirmed,
.menu-item-completed {
  color: var(--status-completed);
}

.menu-item-cancelled {
  color: var(--status-cancelled);
}

.menu-item-no_show {
  color: var(--status-no_show);
}

.no-actions {
  color: var(--text-muted);
}

.reschedule-hint {
  font-size: 11px;
  color: var(--text-muted);
  margin: 4px 0 0;
  white-space: normal;
}

.confirm-text {
  font-size: 13.5px;
  color: var(--text);
  margin: 0 0 20px;
  line-height: 1.5;
}

.empty-state {
  color: var(--text-muted);
  font-size: 13px;
  text-align: center;
  padding: 24px 8px;
}
</style>
