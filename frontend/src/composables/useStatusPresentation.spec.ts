import { describe, expect, it } from 'vitest'
import { useStatusPresentation } from './useStatusPresentation'

describe('useStatusPresentation', () => {
  it('returns distinct color and icon for each known status', () => {
    const { colorFor, iconFor } = useStatusPresentation()

    expect(colorFor('cancelled')).toBe('var(--status-cancelled)')
    expect(colorFor('no_show')).toBe('var(--status-no_show)')
    expect(iconFor('cancelled')).not.toBe(iconFor('no_show'))
  })

  it('falls back to a default value for an unknown status', () => {
    const { colorFor, iconFor } = useStatusPresentation()

    // @ts-expect-error status outside the enum, testing the defensive fallback
    expect(colorFor('unknown')).toBe('var(--text-muted)')
    // @ts-expect-error status outside the enum, testing the defensive fallback
    expect(iconFor('unknown')).toBe('•')
  })
})
