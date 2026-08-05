import { onMounted, onUnmounted, useTemplateRef } from 'vue'

/**
 * Fecha o diálogo com Esc e move o foco para o container assim que ele
 * é montado, para que leitores de tela anunciem o conteúdo do modal.
 * Use com `ref="dialog"` no elemento raiz do modal no template.
 */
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
