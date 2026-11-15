import { router, Link } from '@inertiajs/react'
import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { CheckCircle2, XCircle } from 'lucide-react'
import { RsvpSummaryCards } from '@/features/rsvp/rsvp-summary'
import { RsvpTable } from '@/features/rsvp/rsvp-table'
import type { AdminInvitationDetail, Attendance, PaginationLink, RsvpRow, RsvpSummary } from '@/types'

interface InvitationDetailPageProps {
  invitation: AdminInvitationDetail
  rsvps: {
    data: RsvpRow[]
    links: PaginationLink[]
    [key: string]: unknown
  }
  summary: RsvpSummary
  filter: Attendance | null
}

const filters: { label: string; value: Attendance | null }[] = [
  { label: 'Semua', value: null },
  { label: 'Hadir', value: 'hadir' },
  { label: 'Tidak Hadir', value: 'tidak_hadir' },
  { label: 'Ragu', value: 'ragu' },
]

export default function AdminInvitationDetailPage({
  invitation,
  rsvps,
  summary,
  filter,
}: InvitationDetailPageProps) {
  const visit = (value: Attendance | null) => {
    const query = value !== null ? `?attendance=${value}` : ''
    router.get(`/admin/invitations/${invitation.id}${query}`, {}, { preserveScroll: true, preserveState: true })
  }

  return (
    <DashboardLayout title="Invitation Detail">
      <PageHeader
        title={`${invitation.groom_name} & ${invitation.bride_name}`}
        description="Detail undangan dan seluruh RSVP yang masuk."
        actions={
          <Link href="/admin/invitations">
            <Button variant="outline">Kembali</Button>
          </Link>
        }
      />

      <Card className="mb-6">
        <CardHeader>
          <div className="flex flex-wrap items-center justify-between gap-3">
            <CardTitle>Informasi Undangan</CardTitle>
            {invitation.is_published ? (
              <Badge className="bg-emerald-600 hover:bg-emerald-600">
                <CheckCircle2 className="mr-1 h-3 w-3" />
                Published
              </Badge>
            ) : (
              <Badge variant="secondary">
                <XCircle className="mr-1 h-3 w-3" />
                Draft
              </Badge>
            )}
          </div>
        </CardHeader>
        <CardContent>
          <dl className="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
            <Detail label="Customer" value={invitation.customer_name ?? '—'} hint={invitation.customer_email ?? undefined} />
            <Detail label="Template" value={invitation.template_name ?? '—'} />
            <Detail label="Slug" value={invitation.slug} mono />
            <Detail label="Jumlah Tamu Diundang" value={String(invitation.guests_count)} />
            <Detail label="Total Views" value={String(invitation.view_count)} />
            <Detail label="Berlaku Sampai" value={invitation.expired_at ?? 'Selamanya'} />
          </dl>
        </CardContent>
      </Card>

      <div className="mb-6 flex flex-wrap items-center gap-2">
        {filters.map((f) => (
          <Button
            key={f.label}
            variant={filter === f.value ? 'default' : 'outline'}
            size="sm"
            onClick={() => visit(f.value)}
          >
            {f.label}
          </Button>
        ))}
      </div>

      <RsvpSummaryCards summary={summary} />

      <div className="mt-6">
        <RsvpTable
          rsvps={rsvps.data}
          links={rsvps.links}
          onToggleHidden={(rsvp) =>
            router.put(
              `/admin/invitations/${invitation.id}/rsvps/${rsvp.id}/hidden`,
              { is_hidden: !rsvp.is_hidden },
              { preserveScroll: true }
            )
          }
          description={`RSVP untuk undangan ${invitation.groom_name} & ${invitation.bride_name}.`}
          emptyMessage={
            filter !== null
              ? 'Tidak ada RSVP dengan status ini.'
              : 'Belum ada RSVP untuk undangan ini.'
          }
        />
      </div>
    </DashboardLayout>
  )
}

interface DetailProps {
  label: string
  value: string
  hint?: string
  mono?: boolean
}

function Detail({ label, value, hint, mono }: DetailProps) {
  return (
    <div>
      <dt className="text-muted-foreground">{label}</dt>
      <dd className={mono ? 'mt-0.5 font-mono text-xs' : 'mt-0.5 font-medium'}>{value}</dd>
      {hint && <dd className="mt-0.5 text-xs text-muted-foreground">{hint}</dd>}
    </div>
  )
}