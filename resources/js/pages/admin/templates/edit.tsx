import { useForm, Link } from '@inertiajs/react'
import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
import { Card, CardContent } from '@/components/ui/card'
import { Label } from '@/components/ui/label'
import { Input } from '@/components/ui/input'
import { Button } from '@/components/ui/button'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { AlertCircle } from 'lucide-react'
import { cn } from '@/lib/utils'
import type { TemplateRow } from '@/types'

interface EditPageProps {
  template: TemplateRow
}

export default function AdminTemplateEditPage({ template }: EditPageProps) {
  const { data, setData, put, processing, errors } = useForm({
    name: template.name,
    slug: template.slug,
    component_slug: template.component_slug,
    preview_url: template.preview_url ?? '',
    category: template.category ?? '',
    is_premium: template.is_premium,
    price: template.price ?? '',
    status: template.status,
    thumbnail: null as File | null,
  })

  const submit = (e: React.FormEvent) => {
    e.preventDefault()
    put(`/admin/templates/${template.id}`, { forceFormData: true })
  }

  return (
    <DashboardLayout title="Edit Template">
      <PageHeader
        title="Edit Template"
        description={`Editing "${template.name}"`}
        actions={
          <Link href="/admin/templates">
            <Button variant="outline">Back to Templates</Button>
          </Link>
        }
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
              <Label htmlFor="name">Name</Label>
              <Input
                id="name"
                value={data.name}
                onChange={(e) => setData('name', e.target.value)}
                error={errors.name}
                disabled={processing}
              />
            </div>

            <div className="space-y-3">
              <Label htmlFor="slug">Slug</Label>
              <Input
                id="slug"
                value={data.slug}
                onChange={(e) => setData('slug', e.target.value)}
                error={errors.slug}
                disabled={processing}
              />
            </div>

            <div className="space-y-3">
              <Label htmlFor="component_slug">
                Component Slug <span className="text-muted-foreground font-normal">(Astro folder name)</span>
              </Label>
              <Input
                id="component_slug"
                value={data.component_slug}
                onChange={(e) => setData('component_slug', e.target.value)}
                error={errors.component_slug}
                disabled={processing}
              />
            </div>

            <div className="space-y-3">
              <Label htmlFor="category">Category</Label>
              <Input
                id="category"
                value={data.category}
                onChange={(e) => setData('category', e.target.value)}
                disabled={processing}
              />
            </div>

            <div className="space-y-3">
              <Label htmlFor="preview_url">Preview URL</Label>
              <Input
                id="preview_url"
                type="url"
                value={data.preview_url}
                onChange={(e) => setData('preview_url', e.target.value)}
                error={errors.preview_url}
                disabled={processing}
              />
            </div>

            <div className="space-y-3">
              <Label htmlFor="thumbnail">Thumbnail</Label>
              {template.thumbnail && (
                <img
                  src={`/storage/${template.thumbnail}`}
                  alt="Thumbnail"
                  className="mb-2 h-24 w-auto rounded-lg border object-cover"
                />
              )}
              <Input
                id="thumbnail"
                type="file"
                accept="image/*"
                onChange={(e) => setData('thumbnail', e.target.files?.[0] ?? null)}
                disabled={processing}
                className="text-sm file:mr-3 file:border-0 file:bg-muted file:px-3 file:py-2 file:rounded-md file:text-sm file:cursor-pointer"
              />
              {errors.thumbnail && <p className="text-xs text-destructive">{errors.thumbnail}</p>}
            </div>

            <div className="flex items-center gap-2">
              <input
                id="is_premium"
                type="checkbox"
                checked={data.is_premium}
                onChange={(e) => setData('is_premium', e.target.checked)}
                className="h-4 w-4 rounded border-input"
                disabled={processing}
              />
              <Label htmlFor="is_premium" className="font-normal">Premium template</Label>
            </div>

            {data.is_premium && (
              <div className="space-y-3">
                <Label htmlFor="price">Price (Rp)</Label>
                <Input
                  id="price"
                  type="number"
                  min="0"
                  value={data.price}
                  onChange={(e) => setData('price', e.target.value)}
                  error={errors.price}
                  disabled={processing}
                />
              </div>
            )}

            <div className="space-y-3">
              <Label htmlFor="status">Status</Label>
              <select
                id="status"
                value={data.status}
                onChange={(e) => setData('status', e.target.value as TemplateRow['status'])}
                disabled={processing}
                className={cn(
                  'flex h-10 w-full rounded-md border border-input bg-card px-3 py-2 text-sm',
                  'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-50'
                )}
              >
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
              </select>
            </div>

            <Button type="submit" className="w-full" loading={processing}>
              Save Changes
            </Button>
          </form>
        </CardContent>
      </Card>
    </DashboardLayout>
  )
}
