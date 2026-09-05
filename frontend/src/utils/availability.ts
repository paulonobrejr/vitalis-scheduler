import type { Availability } from '../types/api'

// Index 0 = Sunday ... 6 = Saturday, same convention as Carbon's 'w' used in
// the backend (Practitioner::hasAvailabilityFor) and Date.getDay() in the browser.
export const WEEKDAY_LABELS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']

// Avoids using `new Date('YYYY-MM-DD')`, which the browser interprets as UTC
// midnight and can roll back a day depending on the local timezone.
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
