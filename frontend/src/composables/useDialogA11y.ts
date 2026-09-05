import { onMounted, onUnmounted, useTemplateRef } from 'vue'

// Requires ref="dialog" on the modal's root element in the template.
export function useDialogA11y(onClose: () => void) {
  const dialogRef = useTemplateRef<HTMLElement>('dialog')

  function handleKeydown(event: KeyboardEvent) {
    if (event.key === 'Escape') onClose()
  }

  onMounted(() => {
    document.addEventListener('keydown', handleKeydown)
    dialogRef.value?.focus()
  })

  onUnmounted(() => {
    document.removeEventListener('keydown', handleKeydown)
  })

  return { dialogRef }
}
