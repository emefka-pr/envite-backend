import { usePage } from '@inertiajs/react'
import type { InertiaSharedProps } from '@/types'

/**
 * Absolute URL for a stored media path.
 *
 * Inertia props keep the raw object path (the same value is used as the key
 * when deleting a gallery photo), so the origin comes from the shared
 * `media_base_url` prop instead of being hard-coded to `/storage/`.
 *
 * Values that are already absolute URLs pass through untouched.
 */
export function mediaUrl(
  baseUrl: string | null | undefined,
  path: string | null | undefined
): string | null {
  if (!path) return null
  if (/^https?:\/\//i.test(path)) return path

  return `${(baseUrl ?? '').replace(/\/+$/, '')}/${path.replace(/^\/+/, '')}`
}

/**
 * `mediaUrl` bound to the current page's media base URL.
 */
export function useMediaUrl(): (path: string | null | undefined) => string | null {
  const { media_base_url } = usePage<InertiaSharedProps>().props

  return (path) => mediaUrl(media_base_url, path)
}
