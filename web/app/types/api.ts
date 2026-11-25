export type Role = 'account_manager' | 'client'

export interface User {
  id: number
  name: string
  email: string
  role: Role
  role_label: string
  customer: { id: number, name: string } | null
}
