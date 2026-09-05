import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import StatusBadge from './StatusBadge.vue'

describe('StatusBadge', () => {
  it('marks the icon as aria-hidden to avoid duplicate reading in screen readers', () => {
    const wrapper = mount(StatusBadge, {
      props: { status: 'no_show', label: 'No-Show' },
    })

    const icon = wrapper.find('[aria-hidden="true"]')
    expect(icon.exists()).toBe(true)
    expect(wrapper.text()).toContain('No-Show')
  })
})
