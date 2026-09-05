export function formatAppointmentDateTime(iso: string): string {
  return new Date(iso).toLocaleString('en-GB', {
    weekday: 'short',
    day: '2-digit',
    month: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  })
}

export function formatAppointmentTime(iso: string): string {
  return new Date(iso).toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' })
}

export function formatAppointmentDayLabel(iso: string): string {
  const date = new Date(iso)
  const label = date.toLocaleDateString('en-GB', { weekday: 'long', day: '2-digit', month: 'long' })
  return label.charAt(0).toUpperCase() + label.slice(1)
}

export function appointmentDayKey(iso: string): string {
  const date = new Date(iso)
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

// Traceability between the old and new appointment when rescheduling: shows
// the link from either end, since each appointment only carries one of the
// two ids (the old one points forward, the new one points back).
export function rescheduleLinkLabel(appointment: {
  rescheduled_to_id: number | null
  rescheduled_from_id: number | null
}): string | null {
  if (appointment.rescheduled_to_id) return `Rescheduled → new appointment #${appointment.rescheduled_to_id}`
  if (appointment.rescheduled_from_id) return `Rescheduled from appointment #${appointment.rescheduled_from_id}`
  return null
}
