import { useForm } from '@inertiajs/react'
import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card'
import { Label } from '@/components/ui/label'
import { Input } from '@/components/ui/input'
import { Button } from '@/components/ui/button'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { AlertCircle } from 'lucide-react'
import { TemplateGallery } from '@/features/templates/template-gallery'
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

      {Object.keys(errors).length > 0 && (
        <Alert variant="destructive" className="mb-6">
          <AlertCircle className="h-4 w-4" />
          <AlertDescription>Please fix the errors below.</AlertDescription>
        </Alert>
      )}

      <form onSubmit={submit} className="space-y-6">
        <Card>
          <CardHeader>
            <CardTitle>Choose a Template</CardTitle>
            <CardDescription>Pick the design for your invitation.</CardDescription>
          </CardHeader>
          <CardContent className="space-y-3">
            <TemplateGallery
              templates={templates}
              value={data.template_id}
              onSelect={(id) => setData('template_id', id)}
              disabled={processing}
            />
            {errors.template_id && (
              <p className="text-xs text-destructive">{errors.template_id}</p>
            )}
          </CardContent>
        </Card>

        <Card className="max-w-xl">
          <CardHeader>
            <CardTitle>Couple</CardTitle>
            <CardDescription>The names shown on the invitation.</CardDescription>
          </CardHeader>
          <CardContent className="space-y-4">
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
          </CardContent>
        </Card>
      </form>
    </DashboardLayout>
  )
}
