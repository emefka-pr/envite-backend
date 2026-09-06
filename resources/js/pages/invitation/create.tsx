import { useForm } from '@inertiajs/react'
import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
import { Card, CardContent } from '@/components/ui/card'
import { Label } from '@/components/ui/label'
import { Input } from '@/components/ui/input'
import { Button } from '@/components/ui/button'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { AlertCircle } from 'lucide-react'
import type { TemplateOption } from '@/types'

interface CreatePageProps {
  templates: TemplateOption[]
}

export default function InvitationCreatePage({ templates }: CreatePageProps) {
  const { data, setData, post, processing, errors } = useForm({
    template_id: '',
    groom_name: '',
    bride_name: '',
  })

  const submit = (e: React.FormEvent) => {
    e.preventDefault()
    post('/invitation')
  }

  return (
    <DashboardLayout title="Create Invitation">
      <PageHeader
        title="Create Invitation"
        description="Choose a template and enter the couple's names."
      />

      <Card className="max-w-xl">
        <CardContent className="p-6">
          {Object.keys(errors).length > 0 && (
            <Alert variant="destructive" className="mb-4">
              <AlertCircle className="h-4 w-4" />
              <AlertDescription>Please fix the errors below.</AlertDescription>
            </Alert>
          )}

          <form onSubmit={submit} className="space-y-4">
            <div className="space-y-3">
              <Label htmlFor="template_id">Template</Label>
              <select
                id="template_id"
                value={data.template_id}
                onChange={(e) => setData('template_id', e.target.value)}
                disabled={processing}
                className="flex h-10 w-full rounded-md border border-input bg-card px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50"
              >
                <option value="">Select a template</option>
                {templates.map((t) => (
                  <option key={t.id} value={t.id}>
                    {t.name}{t.is_premium ? ' (Premium)' : ''}
                  </option>
                ))}
              </select>
              {errors.template_id && (
                <p className="text-xs text-destructive">{errors.template_id}</p>
              )}
            </div>

            <div className="space-y-3">
              <Label htmlFor="groom_name">Groom Name</Label>
              <Input
                id="groom_name"
                type="text"
                placeholder="e.g. Budi Santoso"
                value={data.groom_name}
                onChange={(e) => setData('groom_name', e.target.value)}
                error={errors.groom_name}
                disabled={processing}
              />
              {errors.groom_name && (
                <p className="text-xs text-destructive">{errors.groom_name}</p>
              )}
            </div>

            <div className="space-y-3">
              <Label htmlFor="bride_name">Bride Name</Label>
              <Input
                id="bride_name"
                type="text"
                placeholder="e.g. Siti Rahayu"
                value={data.bride_name}
                onChange={(e) => setData('bride_name', e.target.value)}
                error={errors.bride_name}
                disabled={processing}
              />
              {errors.bride_name && (
                <p className="text-xs text-destructive">{errors.bride_name}</p>
              )}
            </div>

            <Button type="submit" className="w-full" loading={processing}>
              Create Invitation
            </Button>
          </form>
        </CardContent>
      </Card>
    </DashboardLayout>
  )
}
