import { router } from '@inertiajs/react'
import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
import { Card, CardContent } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { ActionMenu, type ActionMenuItem } from '@/components/shared/action-menu'
import { CheckCircle2, Eye, XCircle } from 'lucide-react'
import type { AdminInvitationRow } from '@/types'

interface InvitationsPageProps {
  invitations: {
    data: AdminInvitationRow[]
    links: unknown[]
    [key: string]: unknown
  }
  filter: boolean | null
}

export default function AdminInvitationsPage({ invitations, filter }: InvitationsPageProps) {
  const filters = [
    { label: 'All', value: null },
    { label: 'Published', value: '1' },
    { label: 'Draft', value: '0' },
  ]

  const setPublish = (invitation: AdminInvitationRow) => {
    router.put(`/admin/invitations/${invitation.id}/publish`, {
      is_published: !invitation.is_published,
    })
  }

  const invitationActions = (inv: AdminInvitationRow): ActionMenuItem[] => [
    { label: 'View details', icon: Eye, onSelect: () => router.get(`/admin/invitations/${inv.id}`) },
    inv.is_published
      ? { label: 'Unpublish', icon: XCircle, variant: 'destructive', onSelect: () => setPublish(inv) }
      : { label: 'Publish', icon: CheckCircle2, onSelect: () => setPublish(inv) },
  ]

  return (
    <DashboardLayout title="Invitations">
      <PageHeader
        title="Invitations"
        description="Review and publish customer invitations."
        actions={
          <div className="flex items-center gap-2">
            {filters.map((f) => (
              <Button
                key={f.label}
                variant={filter === f.value ? 'default' : 'outline'}
                size="sm"
                onClick={() => {
                  const query = f.value !== null ? `?published=${f.value}` : ''
                  router.get(`/admin/invitations${query}`)
                }}
              >
                {f.label}
              </Button>
            ))}
          </div>
        }
      />

      <Card>
        <CardContent className="p-5">
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b text-left text-muted-foreground">
                  <th className="pb-3 pr-4 font-medium">Couple</th>
                  <th className="pb-3 pr-4 font-medium">Customer</th>
                  <th className="pb-3 pr-4 font-medium">Template</th>
                  <th className="pb-3 pr-4 font-medium">Status</th>
                  <th className="pb-3 pr-4 font-medium">Views</th>
                  <th className="pb-3 pr-4 font-medium">Expired</th>
                  <th className="pb-3 font-medium">Action</th>
                </tr>
              </thead>
              <tbody>
                {invitations.data.map((inv) => (
                  <tr key={inv.id} className="border-b last:border-0">
                    <td className="py-3 pr-4 font-medium">
                      {inv.groom_name} &amp; {inv.bride_name}
                    </td>
                    <td className="py-3 pr-4">{inv.customer_name ?? '—'}</td>
                    <td className="py-3 pr-4">{inv.template_name ?? '—'}</td>
                    <td className="py-3 pr-4">
                      {inv.is_published ? (
                        <Badge className="bg-emerald-600 hover:bg-emerald-600">
                          <CheckCircle2 className="h-3 w-3 mr-1" />
                          Published
                        </Badge>
                      ) : (
                        <Badge variant="secondary">
                          <XCircle className="h-3 w-3 mr-1" />
                          Draft
                        </Badge>
                      )}
                    </td>
                    <td className="py-3 pr-4">{inv.view_count}</td>
                    <td className="py-3 pr-4">{inv.expired_at ?? '—'}</td>
                    <td className="py-3">
                      <ActionMenu items={invitationActions(inv)} />
                    </td>
                  </tr>
                ))}
                {invitations.data.length === 0 && (
                  <tr>
                    <td colSpan={7} className="py-8 text-center text-muted-foreground">
                      No invitations found.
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
