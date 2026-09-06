export interface User {
  id: number
  name: string
  email: string
  role: 'admin' | 'customer'
  status: 'active' | 'inactive' | 'suspended'
  phone?: string | null
}

export interface PageProps {
  auth: {
    user: User | null
  }
  flash: {
    success?: string | null
    error?: string | null
    warning?: string | null
    info?: string | null
  }
  [key: string]: unknown
}
