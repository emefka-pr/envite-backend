import { useForm, Link } from '@inertiajs/react'
import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
import { Card, CardContent } from '@/components/ui/card'
import { Label } from '@/components/ui/label'
import { Input } from '@/components/ui/input'
import { Combobox } from '@/components/ui/combobox'
import { Button } from '@/components/ui/button'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { AlertCircle } from 'lucide-react'

export default function AdminTierCreatePage() {
  const { data, setData, post, processing, errors, reset } = useForm({
    name: '',
    slug: '',
    level: '',
    price: '',
    description: '',
    is_active: '1',
  })

  const submit = (e: React.FormEvent) => {
    e.preventDefault()
    post('/admin/tiers', { onSuccess: () => reset() })
  }

  return (
    <DashboardLayout title="Create Tier">
      <PageHeader
        title="Create Tier"
        description="Tier menentukan harga sekaligus urutan katalog. Level lebih besar = lebih premium."
        actions={
          <Link href="/admin/tiers">
            <Button variant="outline">Back to Tiers</Button>
          </Link>
        }
      />

      <Card>
        <CardContent className="p-6">
          <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2">
            {Object.keys(errors).length > 0 && (
              <Alert variant="destructive" className="sm:col-span-2">
                <AlertCircle className="h-4 w-4" />
                <AlertDescription>Please fix the errors below.</AlertDescription>
              </Alert>
            )}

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
              <Label htmlFor="level">Level</Label>
              <Input
                id="level"
                type="number"
                min="0"
                max="255"
                value={data.level}
                onChange={(e) => setData('level', e.target.value)}
                error={errors.level}
                disabled={processing}
              />
              {errors.level && <p className="text-xs text-destructive">{errors.level}</p>}
              <p className="text-xs text-muted-foreground">
                Harus unik. Semakin besar, semakin mahal dan semakin tinggi posisinya.
              </p>
            </div>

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
              <p className="text-xs text-muted-foreground">Isi 0 untuk tier gratis.</p>
            </div>

            <div className="space-y-3 sm:col-span-2">
              <Label htmlFor="description">Description</Label>
              <Input
                id="description"
                value={data.description}
                onChange={(e) => setData('description', e.target.value)}
                error={errors.description}
                disabled={processing}
              />
              {errors.description && <p className="text-xs text-destructive">{errors.description}</p>}
            </div>

            <div className="space-y-3">
              <Label htmlFor="is_active">Status</Label>
              <Combobox
                id="is_active"
                value={data.is_active}
                onChange={(v) => setData('is_active', v)}
                disabled={processing}
                searchable={false}
                options={[
                  { value: '1', label: 'Active' },
                  { value: '0', label: 'Inactive' },
                ]}
              />
              <p className="text-xs text-muted-foreground">
                Tier nonaktif menyembunyikan semua template-nya dari galeri customer.
              </p>
            </div>

            <Button type="submit" className="w-full sm:col-span-2" loading={processing}>
              Create Tier
            </Button>
          </form>
        </CardContent>
      </Card>
    </DashboardLayout>
  )
}
