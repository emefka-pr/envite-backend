import { router, Link } from '@inertiajs/react'
import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Plus, Pencil, Trash2 } from 'lucide-react'
import { ActionMenu, type ActionMenuItem } from '@/components/shared/action-menu'
import type { TemplateTierRow } from '@/types'

interface TiersPageProps {
  tiers: {
    data: TemplateTierRow[]
    links: unknown[]
    [key: string]: unknown
  }
}

function formatPrice(price?: string | null): string {
  const value = Number(price ?? 0)
  return value > 0 ? `Rp ${value.toLocaleString('id-ID')}` : 'Gratis'
}

export default function AdminTiersPage({ tiers }: TiersPageProps) {
  const handleDelete = (id: number) => {
    if (confirm('Delete this tier? Tiers that still have templates cannot be deleted.')) {
      router.delete(`/admin/tiers/${id}`)
    }
  }

  const tierActions = (tier: TemplateTierRow): ActionMenuItem[] => [
    { label: 'Edit', icon: Pencil, onSelect: () => router.get(`/admin/tiers/${tier.id}/edit`) },
    { label: 'Delete', icon: Trash2, variant: 'destructive', onSelect: () => handleDelete(tier.id) },
  ]

  return (
    <DashboardLayout title="Tiers">
      <PageHeader
        title="Template Tiers"
        description="Kelompokkan template berdasarkan tingkat harga. Satu pembayaran membuka tier itu dan semua tier di bawahnya."
        actions={
          <Link href="/admin/tiers/create">
            <Button>
              <Plus className="h-4 w-4" />
              New Tier
            </Button>
          </Link>
        }
      />

      <Card>
        <CardHeader>
          <CardTitle>All Tiers</CardTitle>
        </CardHeader>
        <CardContent>
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b text-left text-muted-foreground">
                  <th className="pb-3 pr-4 font-medium">Level</th>
                  <th className="pb-3 pr-4 font-medium">Name</th>
                  <th className="pb-3 pr-4 font-medium">Slug</th>
                  <th className="pb-3 pr-4 font-medium">Price</th>
                  <th className="pb-3 pr-4 font-medium">Templates</th>
                  <th className="pb-3 pr-4 font-medium">Status</th>
                  <th className="pb-3 font-medium">Action</th>
                </tr>
              </thead>
              <tbody>
                {tiers.data.map((tier) => (
                  <tr key={tier.id} className="border-b last:border-0">
                    <td className="py-3 pr-4 font-mono text-xs">{tier.level}</td>
                    <td className="py-3 pr-4 font-medium">{tier.name}</td>
                    <td className="py-3 pr-4 font-mono text-xs">{tier.slug}</td>
                    <td className="py-3 pr-4">{formatPrice(tier.price)}</td>
                    <td className="py-3 pr-4">{tier.templates_count ?? 0}</td>
                    <td className="py-3 pr-4">
                      <Badge variant={tier.is_active ? 'default' : 'outline'}>
                        {tier.is_active ? 'Active' : 'Inactive'}
                      </Badge>
                    </td>
                    <td className="py-3">
                      <ActionMenu items={tierActions(tier)} />
                    </td>
                  </tr>
                ))}
                {tiers.data.length === 0 && (
                  <tr>
                    <td colSpan={7} className="py-8 text-center text-muted-foreground">
                      No tiers yet. Create the first one.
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
