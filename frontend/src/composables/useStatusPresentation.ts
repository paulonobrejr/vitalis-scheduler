import type { AppointmentStatusValue } from '../types/api'

/**
 * Color + icon + label per status, in a single place. "Cancelled" and
 * "No-Show" must be visually distinguishable, so each status gets a
 * distinct icon, not just a color (which alone fails for color-blind users).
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
