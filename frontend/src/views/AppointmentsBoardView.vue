<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useAuthStore } from '../stores/auth'
import { useAppointmentsStore } from '../stores/appointments'
import { useRouter } from 'vue-router'
import type { Appointment, AppointmentStatusValue } from '../types/api'
import AppointmentCard from '../components/AppointmentCard.vue'
import CancelDialog from '../components/CancelDialog.vue'
import RescheduleDialog from '../components/RescheduleDialog.vue'
import ScheduleAppointmentDialog from '../components/ScheduleAppointmentDialog.vue'

const auth = useAuthStore()
const store = useAppointmentsStore()
const router = useRouter()

const activeTab = ref<'active' | 'history'>('active')
const toast = ref<{ message: string; kind: 'error' | 'success' } | null>(null)
let toastTimer: ReturnType<typeof setTimeout> | undefined

const cancelTarget = ref<Appointment | null>(null)
const rescheduleTarget = ref<Appointment | null>(null)
const showScheduleDialog = ref(false)

const ACTIVE_COLUMNS: { status: AppointmentStatusValue; label: string }[] = [
  { status: 'scheduled', label: 'Agendada' },
  { status: 'confirmed', label: 'Confirmada' },
  { status: 'in_progress', label: 'Em Atendimento' },
]

let historyLoaded = false

onMounted(() => {
  refresh()
})

async function refresh() {
  try {
    await store.fetchActive()
  } catch {
    showToast('Não foi possível carregar as consultas. Tente novamente em instantes.', 'error')
  }
}

function columnAppointments(status: AppointmentStatusValue) {
  return store.appointments
    .filter((a) => a.status === status)
    .sort((a, b) => a.scheduled_at.localeCompare(b.scheduled_at))
}

const historyAppointments = computed(() =>
  [...store.historyAppointments].sort((a, b) => b.scheduled_at.localeCompare(a.scheduled_at)),
)

const hasMoreHistory = computed(
  () => !!store.historyMeta && store.historyMeta.current_page < store.historyMeta.last_page,
)

async function openHistoryTab() {
  activeTab.value = 'history'
  if (historyLoaded) return
  historyLoaded = true
  try {
    await store.fetchHistory(1)
  } catch {
    showToast('Não foi possível carregar o histórico. Tente novamente em instantes.', 'error')
  }
}

async function loadMoreHistory() {
  try {
    await store.loadMoreHistory()
  } catch {
    showToast('Não foi possível carregar mais consultas. Tente novamente em instantes.', 'error')
  }
}

function showToast(message: string, kind: 'error' | 'success') {
  toast.value = { message, kind }
  clearTimeout(toastTimer)
  toastTimer = setTimeout(() => (toast.value = null), 5000)
}

function extractErrorMessage(err: unknown, fallback: string): string {
  const anyErr = err as { response?: { data?: { message?: string } } }
  return anyErr.response?.data?.message ?? fallback
}

async function handleTransition(appointment: Appointment, status: AppointmentStatusValue) {
  if (status === 'cancelled') {
    cancelTarget.value = appointment
    return
  }
  if (status === 'rescheduled') {
    rescheduleTarget.value = appointment
    return
  }

  try {
    if (status === 'confirmed') await store.confirm(appointment.id)
    else if (status === 'in_progress') await store.start(appointment.id)
    else if (status === 'completed') await store.complete(appointment.id)
    else if (status === 'no_show') await store.markNoShow(appointment.id)
    showToast('Consulta atualizada com sucesso.', 'success')
  } catch (err) {
    showToast(extractErrorMessage(err, 'Não foi possível concluir esta ação.'), 'error')
  }
}

async function confirmCancel(initiator: 'patient' | 'clinic', reason: string) {
  if (!cancelTarget.value) return
  try {
    await store.cancel(cancelTarget.value.id, initiator, reason)
    showToast('Consulta cancelada.', 'success')
    cancelTarget.value = null
  } catch (err) {
    showToast(extractErrorMessage(err, 'Não foi possível cancelar esta consulta.'), 'error')
  }
}

async function confirmReschedule(scheduledAt: string) {
  if (!rescheduleTarget.value) return
  try {
    await store.reschedule(rescheduleTarget.value.id, scheduledAt)
    showToast('Consulta remarcada com sucesso.', 'success')
    rescheduleTarget.value = null
  } catch (err) {
    showToast(extractErrorMessage(err, 'Não foi possível remarcar esta consulta.'), 'error')
  }
}

async function confirmSchedule(payload: { patient_id: number; practitioner_id: number; scheduled_at: string }) {
  try {
    await store.schedule(payload)
    showToast('Consulta agendada com sucesso.', 'success')
    showScheduleDialog.value = false
  } catch (err) {
    showToast(extractErrorMessage(err, 'Não foi possível agendar esta consulta.'), 'error')
  }
}

function logout() {
  auth.logout().finally(() => router.push({ name: 'login' }))
}
</script>

<template>
  <div class="page">
    <header class="topbar">
      <div>
        <h1>Vitalis Scheduler</h1>
        <p class="user-info">
          {{ auth.user?.name }} · {{ auth.isReception ? 'Recepção' : 'Profissional' }}
        </p>
      </div>
      <div class="topbar-actions">
        <button v-if="auth.isReception" class="btn-secondary" @click="router.push({ name: 'directory' })">
          Cadastros
        </button>
        <button v-if="auth.isReception" class="btn-primary" @click="showScheduleDialog = true">
          + Agendar consulta
        </button>
        <button class="btn-secondary" @click="logout">Sair</button>
      </div>
    </header>

    <nav class="tabs">
      <button :class="{ active: activeTab === 'active' }" @click="activeTab = 'active'">Ativas</button>
      <button :class="{ active: activeTab === 'history' }" @click="openHistoryTab">Histórico</button>
    </nav>

    <main class="content">
      <div v-if="store.isLoading" class="empty-state">Carregando consultas…</div>

      <div v-else-if="activeTab === 'active'" class="board">
        <section v-for="column in ACTIVE_COLUMNS" :key="column.status" class="column">
          <h2 class="column-title">
            {{ column.label }}
            <span class="count">{{ columnAppointments(column.status).length }}</span>
          </h2>
          <div class="column-body">
            <p v-if="!columnAppointments(column.status).length" class="empty-column">Nenhuma consulta</p>
            <AppointmentCard
              v-for="appointment in columnAppointments(column.status)"
              :key="appointment.id"
              :appointment="appointment"
              @transition="(status) => handleTransition(appointment, status)"
            />
          </div>
        </section>
      </div>

      <div v-else class="history-list">
        <p v-if="!historyAppointments.length && !store.isLoadingHistory" class="empty-state">
          Nenhuma consulta no histórico ainda.
        </p>
        <AppointmentCard
          v-for="appointment in historyAppointments"
          :key="appointment.id"
          :appointment="appointment"
          @transition="(status) => handleTransition(appointment, status)"
        />
        <p v-if="store.isLoadingHistory" class="empty-state">Carregando…</p>
        <button v-else-if="hasMoreHistory" class="btn-secondary load-more" @click="loadMoreHistory">
          Carregar mais
        </button>
      </div>
    </main>

    <CancelDialog
      v-if="cancelTarget"
      :appointment="cancelTarget"
      @close="cancelTarget = null"
      @confirm="confirmCancel"
    />
    <RescheduleDialog
      v-if="rescheduleTarget"
      :appointment="rescheduleTarget"
      @close="rescheduleTarget = null"
      @confirm="confirmReschedule"
    />
    <ScheduleAppointmentDialog
      v-if="showScheduleDialog"
      @close="showScheduleDialog = false"
      @confirm="confirmSchedule"
    />

    <div v-if="toast" class="toast" :class="toast.kind">{{ toast.message }}</div>
  </div>
</template>

<style scoped>
.page {
  display: flex;
  flex-direction: column;
  min-height: 100svh;
}

.topbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
  padding: 16px 24px;
  background: var(--surface);
  border-bottom: 1px solid var(--border);
}

.topbar h1 {
  font-size: 18px;
}

.user-info {
  margin: 2px 0 0;
  font-size: 12.5px;
  color: var(--text-muted);
}

.topbar-actions {
  display: flex;
  gap: 8px;
}

.btn-primary,
.btn-secondary {
  border-radius: 8px;
  padding: 8px 14px;
  font-weight: 600;
  font-size: 13.5px;
  border: 1px solid var(--border);
}

.btn-primary {
  background: var(--accent);
  color: white;
  border-color: var(--accent);
}

.btn-secondary {
  background: var(--bg);
  color: var(--text);
}

.tabs {
  display: flex;
  gap: 4px;
  padding: 12px 24px 0;
}

.tabs button {
  border: none;
  background: transparent;
  padding: 8px 14px;
  font-weight: 600;
  font-size: 13.5px;
  color: var(--text-muted);
  border-bottom: 2px solid transparent;
}

.tabs button.active {
  color: var(--accent);
  border-color: var(--accent);
}

.content {
  flex: 1;
  padding: 16px 24px 32px;
  overflow-x: auto;
}

.board {
  display: grid;
  grid-template-columns: repeat(3, minmax(260px, 1fr));
  gap: 16px;
  min-width: 800px;
}

@media (max-width: 900px) {
  .board {
    grid-template-columns: 1fr;
    min-width: 0;
  }
}

.column {
  background: color-mix(in srgb, var(--surface) 60%, transparent);
  border-radius: 12px;
  padding: 10px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  min-height: 200px;
}

.column-title {
  font-size: 13.5px;
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 0 4px;
}

.count {
  font-size: 11.5px;
  color: var(--text-muted);
  background: var(--bg);
  border-radius: 999px;
  padding: 1px 7px;
}

.column-body {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.empty-column,
.empty-state {
  color: var(--text-muted);
  font-size: 13px;
  text-align: center;
  padding: 24px 8px;
}

.history-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
  max-width: 640px;
}

.load-more {
  background: var(--bg);
  color: var(--text);
  align-self: center;
  margin-top: 4px;
}

.toast {
  position: fixed;
  bottom: 20px;
  left: 50%;
  transform: translateX(-50%);
  padding: 10px 18px;
  border-radius: 8px;
  font-size: 13.5px;
  font-weight: 600;
  color: white;
  box-shadow: var(--shadow);
  z-index: 100;
}

.toast.error {
  background: var(--danger);
}

.toast.success {
  background: var(--status-completed);
}
</style>
