import { Users, Mail, CheckCircle2, ShoppingCart, DollarSign, Clock } from 'lucide-react'
import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { StatCard } from '@/features/dashboard/stat-card'
import { adminMetricsSchema } from '@/types'

export default function AdminDashboardPage({ metrics }: { metrics?: Record<string, unknown> }) {
  const m = adminMetricsSchema.parse(metrics)

  return (
    <DashboardLayout title="Admin Dashboard">
      <PageHeader
        title="Dashboard"
        description="Monitor customers, invitations, and orders."
      />

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <StatCard
          icon={Users}
          label="Total Customers"
          value={String(m.total_customers)}
          description="Registered accounts"
        />
        <StatCard
          icon={Mail}
          label="Invitations"
          value={String(m.total_invitations)}
          description="All invitations"
        />
        <StatCard
          icon={CheckCircle2}
          label="Published"
          value={String(m.published_invitations)}
          description="Live invitations"
        />
        <StatCard
          icon={ShoppingCart}
          label="Pending Orders"
          value={String(m.pending_orders)}
          description="Awaiting payment"
        />
        <StatCard
          icon={DollarSign}
          label="Revenue"
          value={m.total_revenue.toLocaleString('id-ID')}
          description="From paid orders"
        />
      </div>

      {m.expiring_invitations.length > 0 && (
        <Card className="mt-6">
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <Clock className="h-4 w-4" />
              Invitation akan berakhir dalam 7 hari ({m.expiring_invitations.length})
            </CardTitle>
          </CardHeader>
          <CardContent className="p-0">
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="border-b text-left text-muted-foreground">
                    <th className="pb-3 pr-4 pl-5 font-medium">Invitation</th>
                    <th className="pb-3 pr-4 font-medium">Customer</th>
                    <th className="pb-3 pr-4 font-medium">Expired</th>
                  </tr>
                </thead>
                <tbody>
                  {m.expiring_invitations.map((item) => (
                    <tr key={item.id} className="border-b last:border-b-0">
                      <td className="py-3 pr-4 pl-5">
                        {item.groom_name} &amp; {item.bride_name}
                        <div className="text-xs text-muted-foreground">{item.slug}</div>
                      </td>
                      <td className="py-3 pr-4">
                        {item.customer_name ?? '—'}
                        <div className="text-xs text-muted-foreground">{item.customer_email ?? ''}</div>
                      </td>
                      <td className="py-3 pr-4">{item.expired_at}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </CardContent>
        </Card>
      )}
    </DashboardLayout>
  )
}
