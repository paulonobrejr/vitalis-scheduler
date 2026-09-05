export type UserRole = 'reception' | 'practitioner'

export interface AuthUser {
  id: number
  name: string
  email: string
  role: UserRole
  practitioner_id: number | null
}

export interface Patient {
  id: number
  name: string
  cpf: string
  phone: string
  email: string
  birth_date: string
}

// Minimal patient representation within an appointment - the API
// (PatientSummaryResource) only sends id and name here; sensitive patient
// data (cpf/phone/email/birth date) is restricted to GET /patients, which no
// appointment screen needs to consume.
export interface PatientSummary {
  id: number
  name: string
}

export interface Availability {
  weekday: number
  starts_at: string
  ends_at: string
}

export interface Practitioner {
  id: number
  name: string
  specialty: string
  availabilities?: Availability[]
}

export type AppointmentStatusValue =
  | 'scheduled'
  | 'confirmed'
  | 'in_progress'
  | 'completed'
  | 'rescheduled'
  | 'cancelled'
  | 'no_show'

export interface StatusTransition {
  value: AppointmentStatusValue
  label: string
}

export interface AppointmentStatusHistoryEntry {
  id: number
  from_status: AppointmentStatusValue | null
  from_status_label: string | null
  to_status: AppointmentStatusValue
  to_status_label: string
  reason: string | null
  changed_by: string | null
  created_at: string
}

export interface Appointment {
  id: number
  patient: PatientSummary
  practitioner: Practitioner
  scheduled_at: string
  ends_at: string
  duration_minutes: number
  status: AppointmentStatusValue
  status_label: string
  status_description: string
  available_transitions: StatusTransition[]
  is_final: boolean
  cancellation_initiator: 'patient' | 'clinic' | null
  cancellation_reason: string | null
  cancelled_at: string | null
  is_late_cancellation: boolean | null
  rescheduled_from_id: number | null
  rescheduled_to_id: number | null
  status_history?: AppointmentStatusHistoryEntry[]
  created_at: string
}

export interface ApiError {
  message: string
  errors?: Record<string, string[]>
}

export interface PaginationMeta {
  current_page: number
  last_page: number
  per_page: number
  total: number
}

export interface PaginatedResponse<T> {
  data: T[]
  meta: PaginationMeta
}
