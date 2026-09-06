import { router } from '@inertiajs/react'
import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
import { Card, CardContent } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import type { AdminOrderRow } from '@/types'

interface OrdersPageProps {
  orders: {
    data: AdminOrderRow[]
    links: unknown[]
    [key: string]: unknown
  }
  filter: string | null
}

const statuses = ['pending', 'paid', 'failed', 'expired'] as const

const statusBadgeVariant: Record<AdminOrderRow['status'], 'default' | 'secondary' | 'destructive' | 'outline'> = {
  pending: 'secondary',
  paid: 'default',
  failed: 'destructive',
  expired: 'outline',
}

export default function AdminOrdersPage({ orders, filter }: OrdersPageProps) {
  const filters = [{ label: 'All', value: null }, ...statuses.map(s => ({ label: s, value: s }))]

  return (
    <DashboardLayout title="Orders">
      <PageHeader
        title="Orders"
        description="Read-only list of template orders."
        actions={
          <div className="flex items-center gap-2 flex-wrap">
            {filters.map((f) => (
              <Button
                key={f.label}
                variant={filter === f.value ? 'default' : 'outline'}
                size="sm"
                onClick={() => {
                  const query = f.value !== null ? `?status=${f.value}` : ''
                  router.get(`/admin/orders${query}`)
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
                  <th className="pb-3 pr-4 font-medium">Customer</th>
                  <th className="pb-3 pr-4 font-medium">Template</th>
                  <th className="pb-3 pr-4 font-medium">Amount</th>
                  <th className="pb-3 pr-4 font-medium">Status</th>
                  <th className="pb-3 pr-4 font-medium">Method</th>
                  <th className="pb-3 pr-4 font-medium">Paid At</th>
                  <th className="pb-3 font-medium">Created</th>
                </tr>
              </thead>
              <tbody>
                {orders.data.map((order) => (
                  <tr key={order.id} className="border-b last:border-0">
                    <td className="py-3 pr-4 font-medium">{order.user_name ?? '—'}</td>
                    <td className="py-3 pr-4">{order.template_name ?? '—'}</td>
                    <td className="py-3 pr-4">Rp {order.amount}</td>
                    <td className="py-3 pr-4">
                      <Badge variant={statusBadgeVariant[order.status]}>
                        {order.status}
                      </Badge>
                    </td>
                    <td className="py-3 pr-4">{order.payment_method ?? '—'}</td>
                    <td className="py-3 pr-4">{order.paid_at ?? '—'}</td>
                    <td className="py-3">{order.created_at}</td>
                  </tr>
                ))}
                {orders.data.length === 0 && (
                  <tr>
                    <td colSpan={7} className="py-8 text-center text-muted-foreground">
                      No orders found.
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
