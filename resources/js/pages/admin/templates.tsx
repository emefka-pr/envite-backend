import { router, Link } from '@inertiajs/react'
import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Plus, Pencil, Trash2 } from 'lucide-react'
import { ActionMenu, type ActionMenuItem } from '@/components/shared/action-menu'
import type { TemplateRow } from '@/types'

interface TemplatesPageProps {
    templates: {
        data: TemplateRow[]
        links: unknown[]
        [key: string]: unknown
    }
}

export default function AdminTemplatesPage({ templates }: TemplatesPageProps) {
    const handleDelete = (id: number) => {
        if (confirm('Delete this template?')) {
            router.delete(`/admin/templates/${id}`)
        }
    }

    const templateActions = (t: TemplateRow): ActionMenuItem[] => [
        { label: 'Edit', icon: Pencil, onSelect: () => router.get(`/admin/templates/${t.id}/edit`) },
        { label: 'Delete', icon: Trash2, variant: 'destructive', onSelect: () => handleDelete(t.id) },
    ]

    return (
        <DashboardLayout title="Templates">
            <PageHeader
                title="Templates"
                description="Manage invitation templates. component_slug must match the folder name in the Astro project."
                actions={
                    <Link href="/admin/templates/create">
                        <Button>
                            <Plus className="h-4 w-4" />
                            New Template
                        </Button>
                    </Link>
                }
            />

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
                                    <th className="pb-3 pr-4 font-medium">Tier</th>
                                    <th className="pb-3 pr-4 font-medium">Price</th>
                                    <th className="pb-3 pr-4 font-medium">Status</th>
                                    <th className="pb-3 font-medium">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                {templates.data.map((t) => (
                                    <tr key={t.id} className="border-b last:border-0">
                                        <td className="py-3 pr-4 font-medium">{t.name}</td>
                                        <td className="py-3 pr-4 font-mono text-xs">{t.slug}</td>
                                        <td className="py-3 pr-4">{t.category ?? '—'}</td>
                                        <td className="py-3 pr-4">
                                            <Badge variant={t.tier && Number(t.tier.price) > 0 ? 'default' : 'secondary'}>
                                                {t.tier?.name ?? '—'}
                                            </Badge>
                                        </td>
                                        <td className="py-3 pr-4">
                                            {t.tier && Number(t.tier.price) > 0
                                                ? `Rp ${Number(t.tier.price).toLocaleString('id-ID')}`
                                                : 'Gratis'}
                                        </td>
                                        <td className="py-3 pr-4">
                                            <Badge variant={t.status === 'active' ? 'default' : 'outline'}>
                                                {t.status}
                                            </Badge>
                                        </td>
                                        <td className="py-3">
                                            <ActionMenu items={templateActions(t)} />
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
        </DashboardLayout>
    )
}
