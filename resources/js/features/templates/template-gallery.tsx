import { LayoutTemplate } from 'lucide-react'
import { TemplateCard } from '@/features/templates/template-card'
import type { TemplateOption } from '@/types'

interface TemplateGalleryProps {
  templates: TemplateOption[]
  value: string
  onSelect: (templateId: string) => void
  disabled?: boolean
}

/**
 * Card gallery of every selectable template.
 *
 * Templates arrive already sorted by tier level and then name (see
 * `TemplateRepository::getActive()`), so a single dense grid keeps the tiers
 * readable while filling the row — one grid per tier used to leave the desktop
 * layout with one narrow column of cards and two empty cells per tier.
 * The tier itself is shown on each card (name + price), so no section headers
 * are needed.
 */
export function TemplateGallery({ templates, value, onSelect, disabled = false }: TemplateGalleryProps) {
  if (templates.length === 0) {
    return (
      <div className="rounded-xl border border-dashed p-10 text-center">
        <LayoutTemplate className="mx-auto mb-3 h-8 w-8 text-muted-foreground" />
        <p className="font-medium">No templates available yet</p>
        <p className="text-sm text-muted-foreground">
          Please contact the admin to publish an invitation template.
        </p>
      </div>
    )
  }

  return (
    <div className="@container">
      <div
        role="radiogroup"
        aria-label="Invitation templates"
        // Container queries, not viewport breakpoints: the gallery sits inside
        // cards of different widths (create vs. edit page), so the column count
        // follows the space it actually gets.
        className="grid grid-cols-1 gap-4 @min-[520px]:grid-cols-2 @min-[840px]:grid-cols-3 @min-[1120px]:grid-cols-4"
      >
        {templates.map((template) => (
          <TemplateCard
            key={template.id}
            template={template}
            selected={value === String(template.id)}
            disabled={disabled}
            onSelect={() => onSelect(String(template.id))}
          />
        ))}
      </div>
    </div>
  )
}
