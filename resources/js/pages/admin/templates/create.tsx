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
import type { TemplateTierInfo } from '@/types'

interface CreatePageProps {
    tiers: TemplateTierInfo[]
}

export default function AdminTemplateCreatePage({ tiers }: CreatePageProps) {
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        slug: '',
        component_slug: '',
        preview_url: '',
        category: '',
        tier_id: '',
        status: 'active',
        thumbnail: null as File | null,
    })

    const selectedTier = tiers.find((tier) => String(tier.id) === data.tier_id)

    const submit = (e: React.FormEvent) => {
        e.preventDefault()
        post('/admin/templates', {
            forceFormData: true,
            onSuccess: () => reset(),
        })
    }

    return (
        <DashboardLayout title="Create Template">
            <PageHeader
                title="Create Template"
                description="Add a new invitation template. component_slug must match the folder name in the Astro project."
                actions={
                    <Link href="/admin/templates">
                        <Button variant="outline">Back to Templates</Button>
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
                            <Label htmlFor="status">Status</Label>
                            <Combobox
                                id="status"
                                value={data.status}
                                onChange={(v) => setData('status', v)}
                                disabled={processing}
                                searchable={false}
                                options={[
                                    { value: 'active', label: 'Active' },
                                    { value: 'inactive', label: 'Inactive' },
                                ]}
                            />
                        </div>

                        <div className="space-y-3 sm:col-span-2">
                            <Label htmlFor="thumbnail">Thumbnail</Label>
                            <Input
                                id="thumbnail"
                                type="file"
                                accept="image/*"
                                onChange={(e) => setData('thumbnail', e.target.files?.[0] ?? null)}
                                disabled={processing}
                            />
                            {errors.thumbnail && <p className="text-xs text-destructive">{errors.thumbnail}</p>}
                        </div>

                        <div className="flex items-center gap-2">
                            <div className="w-full space-y-3">
                                <Label htmlFor="tier_id">Tier</Label>
                                <Combobox
                                    id="tier_id"
                                    value={data.tier_id}
                                    onChange={(v) => setData('tier_id', v)}
                                    disabled={processing}
                                    searchable={false}
                                    options={tiers.map((tier) => ({
                                        value: String(tier.id),
                                        label: `${tier.name} — ${
                                            Number(tier.price) > 0
                                                ? `Rp ${Number(tier.price).toLocaleString('id-ID')}`
                                                : 'Gratis'
                                        }`,
                                    }))}
                                />
                                {errors.tier_id && <p className="text-xs text-destructive">{errors.tier_id}</p>}
                                <p className="text-xs text-muted-foreground">
                                    {selectedTier
                                        ? selectedTier.description ?? 'Tier menentukan harga template.'
                                        : 'Pilih tier untuk menentukan harga template.'}
                                </p>
                            </div>
                        </div>

                        <Button type="submit" className="w-full sm:col-span-2" loading={processing}>
                            Create Template
                        </Button>
                    </form>
                </CardContent>
            </Card>
        </DashboardLayout>
    )
}
