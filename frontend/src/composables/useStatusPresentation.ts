import type { AppointmentStatusValue } from '../types/api'

/**
 * Cor + icone + rotulo por status, num unico lugar. O desafio pede
 * explicitamente para diferenciar visualmente "Cancelada" de "Não
 * Compareceu" - por isso cada status tem um icone distinto, nao so uma
 * cor (que sozinha falha para usuarios com daltonismo).
 */
const PRESENTATION: Record<AppointmentStatusValue, { color: string; icon: string }> = {
  scheduled: { color: 'var(--status-scheduled)', icon: '🕘' },
  confirmed: { color: 'var(--status-confirmed)', icon: '✅' },
  in_progress: { color: 'var(--status-in_progress)', icon: '▶️' },
  completed: { color: 'var(--status-completed)', icon: '🏁' },
  rescheduled: { color: 'var(--status-rescheduled)', icon: '↻' },
  cancelled: { color: 'var(--status-cancelled)', icon: '✕' },
  no_show: { color: 'var(--status-no_show)', icon: '⚠' },
}

export function useStatusPresentation() {
  function colorFor(status: AppointmentStatusValue) {
    return PRESENTATION[status]?.color ?? 'var(--text-muted)'
  }

  function iconFor(status: AppointmentStatusValue) {
    return PRESENTATION[status]?.icon ?? '•'
  }

  return { colorFor, iconFor }
}
