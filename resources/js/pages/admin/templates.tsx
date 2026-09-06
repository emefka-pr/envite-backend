import { useForm, Link, router } from '@inertiajs/react'
import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { AlertCircle, Pencil, Trash2 } from 'lucide-react'
import { cn } from '@/lib/utils'
import type { TemplateRow } from '@/types'

interface TemplatesPageProps {
  templates: {
    data: TemplateRow[]
    links: unknown[]
    [key: string]: unknown
  }
}

export default function AdminTemplatesPage({ templates }: TemplatesPageProps) {
  const { data, setData, post, processing, errors, reset } = useForm({
    name: '',
    slug: '',
    component_slug: '',
    preview_url: '',
    category: '',
    is_premium: false,
    price: '',
    status: 'active',
    thumbnail: null as File | null,
  })

  const submit = (e: React.FormEvent) => {
    e.preventDefault()
    post('/admin/templates', {
      forceFormData: true,
      onSuccess: () => reset(),
    })
  }

  const handleDelete = (e: React.MouseEvent, id: number) => {
    e.preventDefault()
    if (confirm('Delete this template?')) {
      router.delete(`/admin/templates/${id}`)
    }
  }

  return (
    <DashboardLayout title="Templates">
      <PageHeader
        title="Templates"
        description="Manage invitation templates. component_slug must match the folder name in the Astro project."
      />

      <div className="grid gap-6 lg:grid-cols-3">
        <div className="lg:col-span-2">
          <Card>
            <CardHeader>
              <CardTitle>All Templates</CardTitle>
            </CardHeader>
            <CardContent>
              <div className="overflow-x-auto">
                <table className="w-full text-sm">
                  <thead>
                    <tr className="border-b text-left text-muted-foreground">
                      <th className="pb-3 pr-4 font-medium">Name</th>
                      <th className="pb-3 pr-4 font-medium">Slug</th>
                      <th className="pb-3 pr-4 font-medium">Category</th>
                      <th className="pb-3 pr-4 font-medium">Premium</th>
                      <th className="pb-3 pr-4 font-medium">Price</th>
                      <th className="pb-3 pr-4 font-medium">Status</th>
                      <th className="pb-3 font-medium">Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    {templates.data.map((t) => (
                      <tr key={t.id} className="border-b last:border-0">
                        <td className="py-3 pr-4 font-medium">{t.name}</td>
                        <td className="py-3 pr-4 font-mono text-xs">{t.slug}</td>
                        <td className="py-3 pr-4">{t.category ?? '—'}</td>
                        <td className="py-3 pr-4">
                          <Badge variant={t.is_premium ? 'default' : 'secondary'}>
                            {t.is_premium ? 'Premium' : 'Free'}
                          </Badge>
                        </td>
                        <td className="py-3 pr-4">{t.price ? `Rp ${t.price}` : '—'}</td>
                        <td className="py-3 pr-4">
                          <Badge variant={t.status === 'active' ? 'default' : 'outline'}>
                            {t.status}
                          </Badge>
                        </td>
                        <td className="py-3">
                          <div className="flex items-center gap-2">
                            <Link href={`/admin/templates/${t.id}/edit`}>
                              <Button variant="ghost" size="icon" aria-label="Edit">
                                <Pencil className="h-4 w-4" />
                              </Button>
                            </Link>
                            <Button
                              variant="ghost"
                              size="icon"
                              className="text-destructive hover:bg-destructive/10"
                              onClick={(e) => handleDelete(e, t.id)}
                              aria-label="Delete"
                            >
                              <Trash2 className="h-4 w-4" />
                            </Button>
                          </div>
                        </td>
                      </tr>
                    ))}
                    {templates.data.length === 0 && (
                      <tr>
                        <td colSpan={7} className="py-8 text-center text-muted-foreground">
                          No templates yet. Create the first one.
                        </td>
                      </tr>
                    )}
                  </tbody>
                </table>
              </div>
            </CardContent>
          </Card>
        </div>

        <Card>
          <CardHeader>
            <CardTitle>Create Template</CardTitle>
          </CardHeader>
          <CardContent>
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
                {errors.name && <p className="text-xs text-destructive">{errors.name}</p>}
              </div>

              <div className="space-y-3">
                <Label htmlFor="slug">
                  Slug <span className="text-muted-foreground font-normal">(auto from name)</span>
                </Label>
                <Input
                  id="slug"
                  value={data.slug}
                  onChange={(e) => setData('slug', e.target.value)}
                  error={errors.slug}
                  disabled={processing}
                />
                {errors.slug && <p className="text-xs text-destructive">{errors.slug}</p>}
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
                {errors.component_slug && <p className="text-xs text-destructive">{errors.component_slug}</p>}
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
                  {errors.price && <p className="text-xs text-destructive">{errors.price}</p>}
                </div>
              )}

              <div className="space-y-3">
                <Label htmlFor="status">Status</Label>
                <select
                  id="status"
                  value={data.status}
                  onChange={(e) => setData('status', e.target.value)}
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
                Create Template
              </Button>
            </form>
          </CardContent>
        </Card>
      </div>
    </DashboardLayout>
  )
}
