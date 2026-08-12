import type { Availability } from '../types/api'

// Indice 0 = domingo ... 6 = sabado, mesma convencao do Carbon 'w' usada no
// backend (Practitioner::hasAvailabilityFor) e de Date.getDay() no browser.
export const WEEKDAY_LABELS = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb']

// Evita usar `new Date('YYYY-MM-DD')`, que o browser interpreta como UTC
// meia-noite e pode "voltar" um dia dependendo do fuso local.
export function weekdayFromDateInput(dateValue: string): number | null {
  const [year, month, day] = dateValue.split('-').map(Number)
  if (!year || !month || !day) return null
  return new Date(year, month - 1, day).getDay()
}

export function windowsForWeekday(availabilities: Availability[], weekday: number): Availability[] {
  return availabilities
    .filter((a) => a.weekday === weekday)
    .slice()
    .sort((a, b) => a.starts_at.localeCompare(b.starts_at))
}

export function groupAvailabilitiesByWeekday(availabilities: Availability[]): Availability[][] {
  return Array.from({ length: 7 }, (_, weekday) => windowsForWeekday(availabilities, weekday))
}

export function formatWindow(window: Availability): string {
  return `${window.starts_at}–${window.ends_at}`
}

export function isTimeWithinWindows(time: string, windows: Availability[]): boolean {
  if (!time) return false
  return windows.some((w) => time >= w.starts_at && time <= w.ends_at)
}
