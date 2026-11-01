import { Check, ExternalLink, ImageOff } from 'lucide-react'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { cn } from '@/lib/utils'
import type { TemplateOption } from '@/types'

interface TemplateCardProps {
  template: TemplateOption
  selected: boolean
  disabled?: boolean
  onSelect: () => void
}

function formatPrice(price?: string | null): string | null {
  if (price === null || price === undefined || price === '') return null
  const value = Number(price)
  if (Number.isNaN(value)) return null
  return `Rp ${value.toLocaleString('id-ID')}`
}

export function TemplateCard({ template, selected, disabled = false, onSelect }: TemplateCardProps) {
  const price = template.is_premium ? formatPrice(template.price) : null

  return (
    <div
      role="radio"
      aria-checked={selected}
      aria-label={template.name}
      tabIndex={disabled ? -1 : 0}
      onClick={() => !disabled && onSelect()}
      onKeyDown={(e) => {
        if (disabled) return
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault()
          onSelect()
        }
      }}
      className={cn(
        'group relative flex flex-col overflow-hidden rounded-xl border bg-card text-left transition-colors',
        'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
        selected ? 'border-primary ring-2 ring-primary' : 'hover:border-input hover:bg-muted/40',
        disabled ? 'cursor-not-allowed opacity-50' : 'cursor-pointer'
      )}
    >
      <div className="relative aspect-[4/3] w-full overflow-hidden border-b bg-muted">
        {template.thumbnail ? (
          <img
            src={`/storage/${template.thumbnail}`}
            alt={template.name}
            className="h-full w-full object-cover"
          />
        ) : (
          <div className="flex h-full w-full items-center justify-center text-muted-foreground">
            <ImageOff className="h-6 w-6" />
          </div>
        )}

        {selected && (
          <span className="absolute right-2 top-2 flex h-6 w-6 items-center justify-center rounded-full bg-primary text-primary-foreground">
            <Check className="h-4 w-4" />
          </span>
        )}
      </div>

      <div className="flex flex-1 flex-col gap-2 p-4">
        <div className="flex items-start justify-between gap-2">
          <p className="font-medium leading-tight">{template.name}</p>
          {template.is_premium ? (
            <Badge variant="default" className="shrink-0">
              Premium
            </Badge>
          ) : (
            <Badge variant="secondary" className="shrink-0">
              Free
            </Badge>
          )}
        </div>

        <p className="text-xs text-muted-foreground">
          {template.category ?? 'Uncategorized'}
          {price ? ` · ${price}` : ''}
        </p>

        <div className="mt-auto pt-2">
          {template.preview_url ? (
            <Button
              type="button"
              variant="outline"
              size="sm"
              onClick={(e) => {
                e.stopPropagation()
                window.open(template.preview_url as string, '_blank', 'noopener,noreferrer')
              }}
            >
              <ExternalLink className="h-4 w-4" />
              Preview
            </Button>
          ) : (
            <p className="text-xs text-muted-foreground">Preview belum tersedia.</p>
          )}
        </div>
      </div>
    </div>
  )
}
