import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import StatusBadge from './StatusBadge.vue'

describe('StatusBadge', () => {
  it('marca o ícone como aria-hidden para não duplicar leitura em screen readers', () => {
    const wrapper = mount(StatusBadge, {
      props: { status: 'no_show', label: 'Não Compareceu' },
    })

    const icon = wrapper.find('[aria-hidden="true"]')
    expect(icon.exists()).toBe(true)
    expect(wrapper.text()).toContain('Não Compareceu')
  })
})
