import { Link } from '@inertiajs/react'
import { Eye, Heart, Mail, CheckCircle2, XCircle, HelpCircle, Pencil, Plus } from 'lucide-react'
import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
import { StatCard } from '@/features/dashboard/stat-card'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { invitationMetricsSchema } from '@/types'

export default function DashboardIndex({ metrics }: { metrics?: Record<string, unknown> }) {
  const m = invitationMetricsSchema.parse(metrics)

  if (!m.has_invitation || !m.invitation) {
    return (
      <DashboardLayout title="Dashboard">
        <PageHeader
          title="Dashboard"
          description="Get started by creating your wedding invitation."
        />
        <Card>
          <CardContent className="p-10 text-center">
            <Mail className="h-12 w-12 mx-auto text-muted-foreground mb-4" />
            <h2 className="text-xl font-semibold mb-2">No invitation yet</h2>
            <p className="text-muted-foreground mb-6">
              Create your invitation to start sharing your special day.
            </p>
            <Link href="/invitation/create">
              <Button>
                <Plus className="h-4 w-4" />
                Create Invitation
              </Button>
            </Link>
          </CardContent>
        </Card>
      </DashboardLayout>
    )
  }

  const inv = m.invitation

  return (
    <DashboardLayout title="Dashboard">
      <PageHeader
        title="Dashboard"
        description="Monitor your invitation, guests, and RSVPs."
        actions={
          <Link href="/invitation/edit">
            <Button variant="outline">
              <Pencil className="h-4 w-4" />
              Edit Invitation
            </Button>
          </Link>
        }
      />

      <Card className="mb-6">
        <CardHeader>
          <div className="flex items-center justify-between">
            <CardTitle>
              {inv.groom_name} &amp; {inv.bride_name}
            </CardTitle>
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
          </div>
        </CardHeader>
        <CardContent>
          <p className="text-sm text-muted-foreground">
            Template: <span className="font-medium text-foreground">{inv.template_name ?? '—'}</span>
            {' · '}
            Public link: <span className="font-mono text-xs">/api/invitations/{inv.slug}</span>
          </p>
        </CardContent>
      </Card>

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <StatCard icon={Eye} label="Total Views" value={String(m.view_count)} description="Public page visits" />
        <StatCard icon={Heart} label="Total RSVPs" value={String(m.rsvp_count)} description="All responses" />
        <StatCard icon={CheckCircle2} label="Attending" value={String(m.attending_count)} description="Confirmed hadir" />
        <StatCard icon={HelpCircle} label="Unsure" value={String(m.unsure_count)} description={`${m.declined_count} declined`} />
      </div>
    </DashboardLayout>
  )
}
