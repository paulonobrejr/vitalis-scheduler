import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '../services/api'
import type { Appointment, AppointmentStatusValue, PaginatedResponse, PaginationMeta } from '../types/api'

export const ACTIVE_STATUSES: AppointmentStatusValue[] = ['scheduled', 'confirmed', 'in_progress']
export const HISTORY_STATUSES: AppointmentStatusValue[] = ['completed', 'rescheduled', 'cancelled', 'no_show']

function isActive(appointment: Appointment): boolean {
  return ACTIVE_STATUSES.includes(appointment.status)
}

function upsertInto(list: Appointment[], updated: Appointment): Appointment[] {
  const index = list.findIndex((a) => a.id === updated.id)
  if (index === -1) return [...list, updated]
  const next = [...list]
  next[index] = updated
  return next
}

function removeFrom(list: Appointment[], id: number): Appointment[] {
  return list.filter((a) => a.id !== id)
}

export const useAppointmentsStore = defineStore('appointments', () => {
  const appointments = ref<Appointment[]>([])
  const isLoading = ref(false)

  const historyAppointments = ref<Appointment[]>([])
  const historyMeta = ref<PaginationMeta | null>(null)
  const isLoadingHistory = ref(false)

  // O board de consultas ativas busca tudo de uma vez, sem paginacao real:
  // o conjunto e limitado pelo dominio (consultas atualmente abertas de uma
  // clinica nunca chegam perto de uma centena). O per_page alto aqui e so um
  // teto de seguranca, nao paginacao de fato - quem cresce sem limite e o
  // historico, tratado por fetchHistory/loadMoreHistory abaixo.
  async function fetchActive() {
    isLoading.value = true
    try {
      const response = await api.get<PaginatedResponse<Appointment>>('/appointments', {
        params: { status: ACTIVE_STATUSES.join(','), per_page: 100 },
      })
      appointments.value = response.data.data
    } finally {
      isLoading.value = false
    }
  }

  async function fetchHistory(page = 1) {
    isLoadingHistory.value = true
    try {
      const response = await api.get<PaginatedResponse<Appointment>>('/appointments', {
        params: { status: HISTORY_STATUSES.join(','), page, per_page: 20 },
      })
      historyAppointments.value =
        page === 1 ? response.data.data : [...historyAppointments.value, ...response.data.data]
      historyMeta.value = response.data.meta
    } finally {
      isLoadingHistory.value = false
    }
  }

  async function loadMoreHistory() {
    if (!historyMeta.value || historyMeta.value.current_page >= historyMeta.value.last_page) return
    await fetchHistory(historyMeta.value.current_page + 1)
  }

  // Roteia a consulta atualizada entre as duas listas conforme o status
  // resultante - necessario porque agora vem de duas buscas paginadas
  // independentes, em vez de um unico array filtrado por computeds.
  function upsert(updated: Appointment) {
    if (isActive(updated)) {
      appointments.value = upsertInto(appointments.value, updated)
      historyAppointments.value = removeFrom(historyAppointments.value, updated.id)
    } else {
      appointments.value = removeFrom(appointments.value, updated.id)
      historyAppointments.value = upsertInto(historyAppointments.value, updated)
    }
  }

  async function schedule(payload: {
    patient_id: number
    practitioner_id: number
    scheduled_at: string
    duration_minutes?: number
  }) {
    const response = await api.post<Appointment>('/appointments', payload)
    upsert(response.data)
    return response.data
  }

  async function confirm(id: number) {
    const response = await api.post<Appointment>(`/appointments/${id}/confirm`)
    upsert(response.data)
    return response.data
  }

  async function start(id: number) {
    const response = await api.post<Appointment>(`/appointments/${id}/start`)
    upsert(response.data)
    return response.data
  }

  async function complete(id: number) {
    const response = await api.post<Appointment>(`/appointments/${id}/complete`)
    upsert(response.data)
    return response.data
  }

  async function markNoShow(id: number) {
    const response = await api.post<Appointment>(`/appointments/${id}/no-show`)
    upsert(response.data)
    return response.data
  }

  async function cancel(id: number, initiator: 'patient' | 'clinic', reason: string) {
    const response = await api.post<Appointment>(`/appointments/${id}/cancel`, { initiator, reason })
    upsert(response.data)
    return response.data
  }

  async function reschedule(id: number, scheduledAt: string) {
    const response = await api.post<Appointment>(`/appointments/${id}/reschedule`, {
      scheduled_at: scheduledAt,
    })
    // A API so devolve a consulta NOVA (a original vira "Remarcada" no
    // banco, mas o endpoint nao retorna esse objeto atualizado) - removemos
    // a original da lista ativa para nao deixa-la presa numa coluna errada
    // ate o proximo fetchActive().
    appointments.value = removeFrom(appointments.value, id)
    upsert(response.data)
    return response.data
  }

  async function fetchDetail(id: number) {
    const response = await api.get<Appointment>(`/appointments/${id}`)
    upsert(response.data)
    return response.data
  }

  return {
    appointments,
    isLoading,
    historyAppointments,
    historyMeta,
    isLoadingHistory,
    fetchActive,
    fetchHistory,
    loadMoreHistory,
    fetchDetail,
    schedule,
    confirm,
    start,
    complete,
    markNoShow,
    cancel,
    reschedule,
  }
})
