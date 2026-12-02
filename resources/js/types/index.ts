import { z } from 'zod'

export interface User {
  id: number
  name: string
  email: string
  role: 'admin' | 'customer'
  status: 'active' | 'inactive' | 'suspended'
  phone?: string | null
  email_verified_at?: string | null
}

export interface TemplateTierInfo {
  id: number
  name: string
  slug: string
  level: number
  price: string
  description?: string | null
}

export interface TemplateTierRow extends TemplateTierInfo {
  is_active: boolean
  templates_count?: number
}

export interface TemplateOption {
  id: number
  name: string
  slug: string
  category?: string | null
  tier: TemplateTierInfo
  thumbnail?: string | null
  preview_url?: string | null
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
      expired_at: z.string().nullable().optional(),
      preview_url: z.string().nullable().optional(),
      guest_count: z.number().optional(),
      has_guest: z.boolean().optional(),
      opened_count: z.number().optional(),
      draft_preview_url: z.string().optional(),
      requires_payment: z.boolean().optional(),
    })
    .nullable(),
  view_count: z.number(),
  rsvp_count: z.number(),
  attending_count: z.number(),
  declined_count: z.number(),
  unsure_count: z.number(),
  attending_guests: z.number().optional(),
})

export type InvitationMetrics = z.infer<typeof invitationMetricsSchema>

export const adminMetricsSchema = z.object({
  total_customers: z.number(),
  total_invitations: z.number(),
  published_invitations: z.number(),
  pending_orders: z.number(),
  total_revenue: z.number(),
  expiring_invitations: z.array(
    z.object({
      id: z.number(),
      slug: z.string(),
      groom_name: z.string(),
      bride_name: z.string(),
      customer_name: z.string().nullable(),
      customer_email: z.string().nullable(),
      expired_at: z.string().nullable(),
    })
  ).default([]),
})

export type AdminMetrics = z.infer<typeof adminMetricsSchema>

export interface TemplateRow {
  id: number
  name: string
  slug: string
  component_slug: string
  preview_url?: string | null
  category?: string | null
  tier_id: number
  tier?: TemplateTierInfo | null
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
  role: 'admin' | 'customer'
  status: 'active' | 'inactive' | 'suspended'
  created_at: string
}

export interface AdminOrderRow {
  id: number
  user_name?: string | null
  template_name?: string | null
  tier_name?: string | null
  amount: string
  status: 'pending' | 'paid' | 'failed' | 'expired'
  payment_method?: string | null
  paid_at?: string | null
  created_at: string
}

export interface OrderInfo {
  id: number
  status: 'pending' | 'paid' | 'failed' | 'expired'
  amount: string
  paid_at?: string | null
}

export interface GiftAccount {
  type?: 'bank' | 'ewallet'
  label?: string | null
  bank_name: string
  account_number: string
  account_holder: string
}

export interface InvitationData {
  groom_name: string
  bride_name: string
  groom_nickname?: string | null
  bride_nickname?: string | null
  groom_parents?: string | null
  bride_parents?: string | null
  venue_name?: string | null
  akad_date?: string | null
  akad_location?: string | null
  resepsi_date?: string | null
  resepsi_location?: string | null
  location_map_url?: string | null
  story?: string | null
  music_url?: string | null
  timezone?: string | null
  gift_accounts?: GiftAccount[] | null
  gift_address?: string | null
  gift_qris_image?: string | null
  is_published?: boolean
  expired_at?: string | null
  cover_image?: string | null
  groom_photo?: string | null
  bride_photo?: string | null
  gallery: string[]
  requires_payment?: boolean
  template?: {
    id: number
    name: string
    thumbnail?: string | null
    tier?: TemplateTierInfo | null
  } | null
}

export interface GuestRow {
  id: number
  name: string
  phone?: string | null
  max_pax?: number | null
  is_attending: boolean | null
  has_opened?: boolean
  open_count?: number
  first_opened_at?: string | null
  share_link: string
}

export interface InertiaSharedProps extends Record<string, unknown> {
  auth: {
    user: User | null
  }
  /** Origin that uploaded media is served from, e.g. `http://localhost:8000/storage`. */
  media_base_url: string
  flash: {
    success?: string
    error?: string
    warning?: string
    info?: string
  }
}

export type Attendance = 'hadir' | 'tidak_hadir' | 'ragu'

export interface RsvpRow {
  id: number
  name: string
  guest_name?: string | null
  attendance: Attendance
  guests: number | null
  message: string | null
  is_hidden?: boolean
  created_at: string
}

export interface RsvpSummary {
  total: number
  hadir: number
  tidak_hadir: number
  ragu: number
  attending_guests: number
}

export interface PaginationLink {
  url: string | null
  label: string
  active: boolean
}

export interface AdminInvitationDetail {
  id: number
  slug: string
  groom_name: string
  bride_name: string
  groom_nickname?: string | null
  bride_nickname?: string | null
  groom_parents?: string | null
  bride_parents?: string | null
  akad_date?: string | null
  akad_location?: string | null
  resepsi_date?: string | null
  resepsi_location?: string | null
  venue_name?: string | null
  location_map_url?: string | null
  story?: string | null
  music_url?: string | null
  timezone?: string | null
  gift_accounts?: GiftAccount[]
  gift_address?: string | null
  cover_image?: string | null
  groom_photo?: string | null
  bride_photo?: string | null
  gallery?: string[]
  customer_name?: string | null
  customer_email?: string | null
  template_name?: string | null
  is_published: boolean
  view_count: number
  expired_at?: string | null
  guests_count: number
  draft_preview_url?: string | null
}
