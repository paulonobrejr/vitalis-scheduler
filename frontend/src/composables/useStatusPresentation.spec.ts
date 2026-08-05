import { describe, expect, it } from 'vitest'
import { useStatusPresentation } from './useStatusPresentation'

describe('useStatusPresentation', () => {
  it('retorna cor e ícone distintos para cada status conhecido', () => {
    const { colorFor, iconFor } = useStatusPresentation()

    expect(colorFor('cancelled')).toBe('var(--status-cancelled)')
    expect(colorFor('no_show')).toBe('var(--status-no_show)')
    expect(iconFor('cancelled')).not.toBe(iconFor('no_show'))
  })

  it('cai num valor padrão para um status desconhecido', () => {
    const { colorFor, iconFor } = useStatusPresentation()

    // @ts-expect-error status fora do enum, testando o fallback defensivo
    expect(colorFor('unknown')).toBe('var(--text-muted)')
    // @ts-expect-error status fora do enum, testando o fallback defensivo
    expect(iconFor('unknown')).toBe('•')
  })
})
