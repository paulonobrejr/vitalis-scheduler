export function formatAppointmentDateTime(iso: string): string {
  return new Date(iso).toLocaleString('pt-BR', {
    weekday: 'short',
    day: '2-digit',
    month: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  })
}

export function formatAppointmentTime(iso: string): string {
  return new Date(iso).toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' })
}

export function formatAppointmentDayLabel(iso: string): string {
  const date = new Date(iso)
  const label = date.toLocaleDateString('pt-BR', { weekday: 'long', day: '2-digit', month: 'long' })
  return label.charAt(0).toUpperCase() + label.slice(1)
}

export function appointmentDayKey(iso: string): string {
  const date = new Date(iso)
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

// Rastreabilidade entre a consulta antiga e a nova ao remarcar: mostra o elo
// em qualquer uma das pontas, já que cada consulta só carrega um dos dois ids
// (a antiga aponta para a frente, a nova aponta para tras).
export function rescheduleLinkLabel(appointment: {
  rescheduled_to_id: number | null
  rescheduled_from_id: number | null
}): string | null {
  if (appointment.rescheduled_to_id) return `Remarcada → nova consulta #${appointment.rescheduled_to_id}`
  if (appointment.rescheduled_from_id) return `Remarcada a partir da consulta #${appointment.rescheduled_from_id}`
  return null
}
