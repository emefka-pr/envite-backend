import { LayoutTemplate } from 'lucide-react'
import { TemplateCard } from '@/features/templates/template-card'
import type { TemplateOption } from '@/types'

interface TemplateGalleryProps {
  templates: TemplateOption[]
  value: string
  onSelect: (templateId: string) => void
  disabled?: boolean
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

  return (
    <div
      role="radiogroup"
      aria-label="Invitation templates"
      className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3"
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
  )
}
