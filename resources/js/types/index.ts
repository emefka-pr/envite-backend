import { z } from 'zod'

export interface User {
  id: number
  name: string
  email: string
  role: 'admin' | 'customer'
  status: 'active' | 'inactive' | 'suspended'
  phone?: string | null
}

export interface TemplateOption {
  id: number
  name: string
  is_premium: boolean
}

export const invitationMetricsSchema = z.object({
  has_invitation: z.boolean(),
  invitation: z
    .object({
      slug: z.string(),
      groom_name: z.string(),
      bride_name: z.string(),
      template_name: z.string().nullable(),
      is_published: z.boolean(),
    })
    .nullable(),
  view_count: z.number(),
  rsvp_count: z.number(),
  attending_count: z.number(),
  declined_count: z.number(),
  unsure_count: z.number(),
})

export type InvitationMetrics = z.infer<typeof invitationMetricsSchema>

export const adminMetricsSchema = z.object({
  total_customers: z.number(),
  total_invitations: z.number(),
  published_invitations: z.number(),
  pending_orders: z.number(),
  total_revenue: z.number(),
})

export type AdminMetrics = z.infer<typeof adminMetricsSchema>

export interface TemplateRow {
  id: number
  name: string
  slug: string
  component_slug: string
  preview_url?: string | null
  category?: string | null
  is_premium: boolean
  price?: string | null
  status: 'active' | 'inactive'
  thumbnail?: string | null
}

export interface AdminInvitationRow {
  id: number
  groom_name: string
  bride_name: string
  customer_name?: string | null
  template_name?: string | null
  is_published: boolean
  view_count: number
  expired_at?: string | null
}

export interface AdminUserRow {
  id: number
  name: string
  email: string
  phone?: string | null
  status: 'active' | 'inactive' | 'suspended'
  created_at: string
}

export interface AdminOrderRow {
  id: number
  user_name?: string | null
  template_name?: string | null
  amount: string
  status: 'pending' | 'paid' | 'failed' | 'expired'
  payment_method?: string | null
  paid_at?: string | null
  created_at: string
}

export interface InvitationData {
  groom_name: string
  bride_name: string
  groom_nickname?: string | null
  bride_nickname?: string | null
  akad_date?: string | null
  akad_location?: string | null
  resepsi_date?: string | null
  resepsi_location?: string | null
  location_map_url?: string | null
  story?: string | null
  music_url?: string | null
  cover_image?: string | null
  gallery: string[]
}

export interface InertiaSharedProps extends Record<string, unknown> {
  auth: {
    user: User | null
  }
  flash: {
    success?: string
    error?: string
    warning?: string
    info?: string
  }
}
