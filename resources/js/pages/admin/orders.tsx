import { router } from '@inertiajs/react'
import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
import { Card, CardContent } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { ActionMenu, type ActionMenuItem } from '@/components/shared/action-menu'
import { CheckCircle2, Clock, RotateCcw, XCircle } from 'lucide-react'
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

const statusLabel: Record<AdminOrderRow['status'], string> = {
  pending: 'Pending',
  paid: 'Paid',
  failed: 'Failed',
  expired: 'Expired',
}

export default function AdminOrdersPage({ orders, filter }: OrdersPageProps) {
  const filters = [{ label: 'All', value: null }, ...statuses.map(s => ({ label: statusLabel[s], value: s }))]

  const setStatus = (order: AdminOrderRow, status: AdminOrderRow['status']) => {
    if (status === 'paid' && !window.confirm('Tandai order ini sebagai lunas?')) return
    router.put(`/admin/orders/${order.id}/status`, { status }, { preserveScroll: true })
  }

  const orderActions = (order: AdminOrderRow): ActionMenuItem[] => {
    const items: ActionMenuItem[] = []

    if (order.status !== 'paid') {
      items.push({
        label: 'Tandai Lunas',
        icon: CheckCircle2,
        onSelect: () => setStatus(order, 'paid'),
      })
    }

    if (order.status !== 'pending') {
      items.push({
        label: 'Kembalikan ke Pending',
        icon: RotateCcw,
        onSelect: () => setStatus(order, 'pending'),
      })
    }

    if (order.status !== 'failed') {
      items.push({
        label: 'Tandai Gagal',
        icon: XCircle,
        variant: 'destructive',
        onSelect: () => setStatus(order, 'failed'),
      })
    }

    if (order.status !== 'expired') {
      items.push({
        label: 'Tandai Kedaluwarsa',
        icon: Clock,
        onSelect: () => setStatus(order, 'expired'),
      })
    }

    return items
  }

  return (
    <DashboardLayout title="Orders">
      <PageHeader
        title="Orders"
        description="Konfirmasi pembayaran manual untuk template premium. Integrasi gateway nantinya hanya menggantikan langkah ini."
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
                  <th className="pb-3 pr-4 font-medium">Tier</th>
                  <th className="pb-3 pr-4 font-medium">Amount</th>
                  <th className="pb-3 pr-4 font-medium">Status</th>
                  <th className="pb-3 pr-4 font-medium">Method</th>
                  <th className="pb-3 pr-4 font-medium">Paid At</th>
                  <th className="pb-3 pr-4 font-medium">Created</th>
                  <th className="pb-3 font-medium">Action</th>
                </tr>
              </thead>
              <tbody>
                {orders.data.map((order) => (
                  <tr key={order.id} className="border-b last:border-0">
                    <td className="py-3 pr-4 font-medium">{order.user_name ?? '—'}</td>
                    <td className="py-3 pr-4">{order.template_name ?? '—'}</td>
                    <td className="py-3 pr-4">{order.tier_name ?? '—'}</td>
                    <td className="py-3 pr-4">Rp {order.amount}</td>
                    <td className="py-3 pr-4">
                      <Badge variant={statusBadgeVariant[order.status]}>
                        {statusLabel[order.status]}
                      </Badge>
                    </td>
                    <td className="py-3 pr-4">{order.payment_method ?? '—'}</td>
                    <td className="py-3 pr-4">{order.paid_at ?? '—'}</td>
                    <td className="py-3 pr-4">{order.created_at}</td>
                    <td className="py-3">
                      <ActionMenu items={orderActions(order)} />
                    </td>
                  </tr>
                ))}
                {orders.data.length === 0 && (
                  <tr>
                    <td colSpan={9} className="py-8 text-center text-muted-foreground">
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