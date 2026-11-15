import { LayoutTemplate } from 'lucide-react'
import { TemplateCard } from '@/features/templates/template-card'
import { CardDescription, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import type { TemplateOption } from '@/types'

interface TemplateGalleryProps {
  templates: TemplateOption[]
  value: string
  onSelect: (templateId: string) => void
  disabled?: boolean
}

function formatPrice(price?: string | null): string | null {
  if (price === null || price === undefined || price === '') return null
  const value = Number(price)
  if (Number.isNaN(value) || value <= 0) return null
  return `Rp ${value.toLocaleString('id-ID')}`
}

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

  // Templates arrive sorted by tier level, so grouping keeps that order.
  const groups = new Map<string, { tier: TemplateOption['tier']; templates: TemplateOption[] }>()

  for (const template of templates) {
    const key = String(template.tier.id)
    const group = groups.get(key)

    if (group) {
      group.templates.push(template)
    } else {
      groups.set(key, { tier: template.tier, templates: [template] })
    }
  }

  return (
    <div role="radiogroup" aria-label="Invitation templates" className="space-y-8">
      {Array.from(groups.values()).map((group) => {
        const price = formatPrice(group.tier.price)

        return (
          <section key={group.tier.id} aria-labelledby={`tier-${group.tier.slug}`}>
            <div className="mb-3 flex flex-wrap items-center gap-2">
              <CardTitle id={`tier-${group.tier.slug}`}>{group.tier.name}</CardTitle>
              {price && <Badge>{price}</Badge>}
              <CardDescription className="basis-full sm:basis-auto">
                {group.tier.description ?? `${group.templates.length} template`}
              </CardDescription>
            </div>

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
              {group.templates.map((template) => (
                <TemplateCard
                  key={template.id}
                  template={template}
                  selected={value === String(template.id)}
                  disabled={disabled}
                  onSelect={() => onSelect(String(template.id))}
                />
              ))}
            </div>
          </section>
        )
      })}
    </div>
  )
}
