import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import type { Appointment } from '../types/api'
import api from '../services/api'
import { useAppointmentsStore } from './appointments'

vi.mock('../services/api', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
  },
}))

function makeAppointment(overrides: Partial<Appointment> = {}): Appointment {
  return {
    id: 1,
    patient: { id: 1, name: 'Paciente', cpf: '***', phone: '', email: '', birth_date: '' },
    practitioner: { id: 1, name: 'Profissional', specialty: 'Clínico' },
    scheduled_at: '2026-08-05T10:00:00Z',
    ends_at: '2026-08-05T10:30:00Z',
    duration_minutes: 30,
    status: 'scheduled',
    status_label: 'Agendada',
    status_description: '',
    available_transitions: [],
    is_final: false,
    cancellation_initiator: null,
    cancellation_reason: null,
    cancelled_at: null,
    is_late_cancellation: null,
    rescheduled_from_id: null,
    rescheduled_to_id: null,
    created_at: '2026-08-05T09:00:00Z',
    ...overrides,
  }
}

describe('useAppointmentsStore', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.mocked(api.get).mockReset()
    vi.mocked(api.post).mockReset()
  })

  it('substitui a consulta na lista ao confirmar, em vez de duplicá-la', async () => {
    const store = useAppointmentsStore()
    store.appointments = [makeAppointment({ id: 1, status: 'scheduled' })]

    vi.mocked(api.post).mockResolvedValue({
      data: makeAppointment({ id: 1, status: 'confirmed' }),
    })

    await store.confirm(1)

    expect(store.appointments).toHaveLength(1)
    expect(store.appointments[0].status).toBe('confirmed')
  })

  it('adiciona a consulta agendada à lista quando ela ainda não existe', async () => {
    const store = useAppointmentsStore()
    expect(store.appointments).toHaveLength(0)

    vi.mocked(api.post).mockResolvedValue({ data: makeAppointment({ id: 42 }) })

    await store.schedule({
      patient_id: 1,
      practitioner_id: 1,
      scheduled_at: '2026-08-05T10:00:00Z',
    })

    expect(store.appointments).toHaveLength(1)
    expect(store.appointments[0].id).toBe(42)
  })
})
