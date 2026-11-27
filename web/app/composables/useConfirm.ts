import { BaseConfirmDialog } from '#components'

type ConfirmOptions = { title: string, description?: string, confirmLabel?: string, tone?: 'danger' | 'neutral' }

/** `if (!(await confirm({ title: '…' }))) return` — in-app replacement for window.confirm. */
export function useConfirm() {
  const overlay = useOverlay()
  const dialog = overlay.create(BaseConfirmDialog)
  return async (options: ConfirmOptions): Promise<boolean> => (await dialog.open(options).result) === true
}
