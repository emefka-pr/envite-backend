import { Users, Mail, CheckCircle2, ShoppingCart, DollarSign } from 'lucide-react'
import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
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
    </DashboardLayout>
  )
}
