<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import draggable from 'vuedraggable'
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

const ACTIVE_COLUMNS: { status: 'scheduled' | 'confirmed' | 'in_progress'; label: string }[] = [
  { status: 'scheduled', label: 'Agendada' },
  { status: 'confirmed', label: 'Confirmada' },
  { status: 'in_progress', label: 'Em Atendimento' },
]

let historyLoaded = false

const kpis = computed(() => {
  const all = store.appointments
  const active = all.filter((a) => ['scheduled', 'confirmed', 'in_progress'].includes(a.status)).length
  const confirmed = all.filter((a) => a.status === 'confirmed').length
  const inProgress = all.filter((a) => a.status === 'in_progress').length
  const completed = all.filter((a) => a.status === 'completed').length
  const noShow = all.filter((a) => a.status === 'no_show').length
  const attendanceBase = completed + noShow
  const attendanceRate = attendanceBase === 0 ? null : Math.round((completed / attendanceBase) * 100)

  return [
    { label: 'Consultas ativas', value: String(active) },
    { label: 'Confirmadas', value: String(confirmed) },
    { label: 'Em atendimento', value: String(inProgress) },
    { label: 'Taxa de comparecimento', value: attendanceRate === null ? '—' : `${attendanceRate}%` },
  ]
})

const columnCards = reactive<Record<'scheduled' | 'confirmed' | 'in_progress', Appointment[]>>({
  scheduled: [],
  confirmed: [],
  in_progress: [],
})

onMounted(() => {
  refresh()
})

async function refresh() {
  try {
    await store.fetchActive()
  } catch {
    showToast('Não foi possível carregar as consultas. Tente novamente em instantes.', 'error')
  } finally {
    syncColumns()
  }
}

function columnAppointments(status: AppointmentStatusValue) {
  return store.appointments
    .filter((a) => a.status === status)
    .sort((a, b) => a.scheduled_at.localeCompare(b.scheduled_at))
}

function syncColumns() {
  for (const column of ACTIVE_COLUMNS) {
    columnCards[column.status] = columnAppointments(column.status)
  }
}

function canDrop(evt: { draggedContext?: { element?: Appointment } }, targetStatus: AppointmentStatusValue) {
  const element = evt.draggedContext?.element
  if (!element) return true
  return element.available_transitions.some((t) => t.value === targetStatus)
}

function onColumnDrop(
  evt: { added?: { element: Appointment }; removed?: { element: Appointment } },
  targetStatus: AppointmentStatusValue,
) {
  if (!evt.added) return
  handleTransition(evt.added.element, targetStatus)
}

function onDragStart() {
  document.body.classList.add('dragging')
}

function onDragEnd() {
  document.body.classList.remove('dragging')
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
  const anyErr = err as {
    response?: { data?: { message?: string; errors?: Record<string, string[]> } }
  }
  const errors = anyErr.response?.data?.errors
  if (errors) {
    const firstMessage = Object.values(errors)[0]?.[0]
    if (firstMessage) return firstMessage
  }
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
  syncColumns()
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
  syncColumns()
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
  syncColumns()
}

async function confirmSchedule(payload: { patient_id: number; practitioner_id: number; scheduled_at: string }) {
  try {
    await store.schedule(payload)
    showToast('Consulta agendada com sucesso.', 'success')
    showScheduleDialog.value = false
  } catch (err) {
    showToast(extractErrorMessage(err, 'Não foi possível agendar esta consulta.'), 'error')
  }
  syncColumns()
}

function logout() {
  auth.logout().finally(() => router.push({ name: 'login' }))
}
</script>

<template>
  <div class="page">
    <header class="topbar">
      <div class="container topbar-inner">
        <div class="brand">
          <svg class="brand-icon" viewBox="0 0 32 32" fill="none" aria-hidden="true">
            <rect width="32" height="32" rx="9" fill="rgba(255,255,255,0.16)" />
            <path
              d="M9 17.5h2.6l1.8-3.4 2.6 6.4 1.9-4.5h1.6"
              stroke="#fff"
              stroke-width="1.8"
              stroke-linecap="round"
              stroke-linejoin="round"
              fill="none"
            />
            <path
              d="M16 22c-3.6-2.3-6.4-4.6-6.4-7.6a3.4 3.4 0 0 1 6.4-1.7 3.4 3.4 0 0 1 6.4 1.7c0 3-2.8 5.3-6.4 7.6Z"
              stroke="#fff"
              stroke-width="1.6"
              stroke-linejoin="round"
              fill="none"
            />
          </svg>
          <div>
            <h1>Vitalis Scheduler</h1>
            <p class="user-info">
              {{ auth.user?.name }} · {{ auth.isReception ? 'Recepção' : 'Profissional' }}
            </p>
          </div>
        </div>
        <div class="topbar-actions">
          <button v-if="auth.isReception" class="btn btn-outline-inverse" @click="router.push({ name: 'directory' })">
            Cadastros
          </button>
          <button v-if="auth.isReception" class="btn btn-dark" @click="showScheduleDialog = true">
            + Agendar consulta
          </button>
          <button class="btn btn-outline-inverse" @click="logout">Sair</button>
        </div>
      </div>
    </header>

    <div class="container">
      <section class="kpi-strip">
        <div v-for="kpi in kpis" :key="kpi.label" class="kpi-tile">
          <span class="kpi-value">{{ kpi.value }}</span>
          <span class="kpi-label">{{ kpi.label }}</span>
        </div>
      </section>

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
              <span class="count">{{ columnCards[column.status].length }}</span>
            </h2>
            <p v-if="!columnCards[column.status].length" class="empty-column">Nenhuma consulta</p>
            <draggable
              v-model="columnCards[column.status]"
              item-key="id"
              tag="div"
              class="column-body"
              group="board-columns"
              :sort="false"
              :force-fallback="true"
              ghost-class="card-ghost"
              :move="(evt: any) => canDrop(evt, column.status)"
              @change="(evt: any) => onColumnDrop(evt, column.status)"
              @start="onDragStart"
              @end="onDragEnd"
            >
              <template #item="{ element }">
                <AppointmentCard
                  :appointment="element"
                  @transition="(status) => handleTransition(element, status)"
                />
              </template>
            </draggable>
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
          <button v-else-if="hasMoreHistory" class="btn btn-secondary load-more" @click="loadMoreHistory">
            Carregar mais
          </button>
        </div>
      </main>
    </div>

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

    <div v-if="toast" class="toast" :class="toast.kind" role="status" aria-live="polite">
      {{ toast.message }}
    </div>
  </div>
</template>

<style scoped>
.page {
  display: flex;
  flex-direction: column;
  min-height: 100svh;
}

.topbar {
  background: linear-gradient(120deg, var(--brand) 0%, var(--brand-strong) 100%);
  color: white;
}

.topbar-inner {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
  padding-block: 20px;
}

.brand {
  display: flex;
  align-items: center;
  gap: 12px;
}

.brand-icon {
  width: 34px;
  height: 34px;
  flex-shrink: 0;
}

.topbar h1 {
  font-size: 18px;
  color: white;
}

.user-info {
  margin: 2px 0 0;
  font-size: 12.5px;
  color: rgba(255, 255, 255, 0.75);
}

.topbar-actions {
  display: flex;
  gap: 8px;
}

.btn-dark {
  background: var(--ink);
  color: white;
}

.btn-dark:hover {
  transform: translateY(-1px);
}

.btn-outline-inverse {
  background: transparent;
  color: white;
  border: 1px solid rgba(255, 255, 255, 0.5);
}

.btn-outline-inverse:hover {
  background: rgba(255, 255, 255, 0.12);
}

.kpi-strip {
  display: flex;
  gap: 12px;
  padding-top: 16px;
  overflow-x: auto;
}

.kpi-tile {
  flex: 1;
  min-width: 140px;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  padding: 14px 16px;
  display: flex;
  flex-direction: column;
  gap: 2px;
  box-shadow: var(--shadow);
}

.kpi-value {
  font-size: 24px;
  font-weight: 800;
  color: var(--brand);
  letter-spacing: -0.02em;
}

.kpi-label {
  font-size: 12.5px;
  color: var(--text-muted);
  font-weight: 500;
}

.tabs {
  display: inline-flex;
  gap: 2px;
  padding: 4px;
  margin-top: 16px;
  background: var(--surface-tint);
  border-radius: var(--radius-pill);
}

.tabs button {
  border: none;
  background: transparent;
  padding: 8px 18px;
  font-weight: 700;
  font-size: 13.5px;
  color: var(--text-muted);
  border-radius: var(--radius-pill);
  transition: background 0.15s, color 0.15s;
}

.tabs button.active {
  color: white;
  background: var(--brand);
}

.content {
  flex: 1;
  padding: 16px 0 32px;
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
  border-radius: var(--radius-md);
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
  border-radius: var(--radius-pill);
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
  align-self: center;
  margin-top: 4px;
}

.toast {
  position: fixed;
  bottom: 20px;
  left: 50%;
  transform: translateX(-50%);
  padding: 10px 18px;
  border-radius: var(--radius-pill);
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
