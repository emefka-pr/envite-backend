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
