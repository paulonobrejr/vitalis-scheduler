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

  // The active appointments board fetches everything at once, without real
  // pagination: the set is bounded by the domain (a clinic's currently open
  // appointments never come close to a hundred). The high per_page here is
  // just a safety cap, not actual pagination - what grows without bound is
  // the history, handled by fetchHistory/loadMoreHistory below.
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

  // Routes the updated appointment between the two lists according to the
  // resulting status - necessary because it now comes from two independent
  // paginated fetches, instead of a single array filtered by computeds.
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
    // The API only returns the NEW appointment in the response body (the
    // original becomes "Rescheduled" in the database) - fetch the original
    // again so it leaves the active list and enters the history with the
    // correct status, instead of staying stuck in the wrong column until the
    // next fetchActive().
    upsert(response.data)
    await fetchDetail(id)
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
