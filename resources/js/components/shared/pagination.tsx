import { Link } from '@inertiajs/react'
import { cn } from '@/lib/utils'
import type { PaginationLink } from '@/types'

interface PaginationProps {
  links: PaginationLink[]
  className?: string
}

/**
 * Renders a Laravel paginator's `links` array.
 *
 * The API returns labels containing HTML entities (`&laquo; Previous`), so they
 * are decoded before rendering. Hidden when there is only a single page.
 */
export function Pagination({ links, className }: PaginationProps) {
  if (links.length <= 3) return null

  return (
    <nav className={cn('flex flex-wrap items-center gap-1', className)} aria-label="Pagination">
      {links.map((link, index) => {
        const label = decodeLabel(link.label)

        if (!link.url) {
          return (
            <span
              key={`${label}-${index}`}
              className="rounded-md border px-3 py-1.5 text-sm text-muted-foreground/50"
            >
              {label}
            </span>
          )
        }

        return (
          <Link
            key={`${label}-${index}`}
            href={link.url}
            preserveScroll
            className={cn(
              'rounded-md border px-3 py-1.5 text-sm transition-colors hover:bg-muted',
              link.active && 'border-primary bg-primary text-primary-foreground hover:bg-primary'
            )}
          >
            {label}
          </Link>
        )
      })}
    </nav>
  )
}

function decodeLabel(label: string): string {
  return label
    .replace(/&laquo;/g, '«')
    .replace(/&raquo;/g, '»')
    .replace(/&amp;/g, '&')
    .replace(/&nbsp;/g, ' ')
}