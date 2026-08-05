import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '../services/api'
import type { Appointment } from '../types/api'

export const useAppointmentsStore = defineStore('appointments', () => {
  const appointments = ref<Appointment[]>([])
  const isLoading = ref(false)

  async function fetchAll() {
    isLoading.value = true
    try {
      const response = await api.get<Appointment[]>('/appointments')
      appointments.value = response.data
    } finally {
      isLoading.value = false
    }
  }

  function replaceInList(updated: Appointment) {
    const index = appointments.value.findIndex((a) => a.id === updated.id)
    if (index !== -1) {
      appointments.value[index] = updated
    } else {
      appointments.value.push(updated)
    }
  }

  async function schedule(payload: {
    patient_id: number
    practitioner_id: number
    scheduled_at: string
    duration_minutes?: number
  }) {
    const response = await api.post<Appointment>('/appointments', payload)
    replaceInList(response.data)
    return response.data
  }

  async function confirm(id: number) {
    const response = await api.post<Appointment>(`/appointments/${id}/confirm`)
    replaceInList(response.data)
    return response.data
  }

  async function start(id: number) {
    const response = await api.post<Appointment>(`/appointments/${id}/start`)
    replaceInList(response.data)
    return response.data
  }

  async function complete(id: number) {
    const response = await api.post<Appointment>(`/appointments/${id}/complete`)
    replaceInList(response.data)
    return response.data
  }

  async function markNoShow(id: number) {
    const response = await api.post<Appointment>(`/appointments/${id}/no-show`)
    replaceInList(response.data)
    return response.data
  }

  async function cancel(id: number, initiator: 'patient' | 'clinic', reason: string) {
    const response = await api.post<Appointment>(`/appointments/${id}/cancel`, { initiator, reason })
    replaceInList(response.data)
    return response.data
  }

  async function reschedule(id: number, scheduledAt: string) {
    const response = await api.post<Appointment>(`/appointments/${id}/reschedule`, {
      scheduled_at: scheduledAt,
    })
    replaceInList(response.data)
    await fetchDetail(id)
    return response.data
  }

  async function fetchDetail(id: number) {
    const response = await api.get<Appointment>(`/appointments/${id}`)
    replaceInList(response.data)
    return response.data
  }

  return {
    appointments,
    isLoading,
    fetchAll,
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
