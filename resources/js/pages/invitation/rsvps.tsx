import { router } from '@inertiajs/react'
import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
import { Button } from '@/components/ui/button'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { AlertTriangle, Download, ExternalLink, Users } from 'lucide-react'
import { RsvpSummaryCards } from '@/features/rsvp/rsvp-summary'
import { RsvpTable } from '@/features/rsvp/rsvp-table'
import type { Attendance, PaginationLink, RsvpRow, RsvpSummary } from '@/types'

interface RsvpsPageProps {
  invitation: {
    slug: string
    groom_name: string
    bride_name: string
    is_published: boolean
  }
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

export default function InvitationRsvpsPage({ invitation, rsvps, summary, filter }: RsvpsPageProps) {
  const visit = (value: Attendance | null) => {
    const query = value !== null ? `?attendance=${value}` : ''
    router.get(`/invitation/rsvps${query}`, {}, { preserveScroll: true, preserveState: true })
  }

  return (
    <DashboardLayout title="RSVP">
      <PageHeader
        title="RSVP"
        description={`Konfirmasi kehadiran untuk undangan ${invitation.groom_name} & ${invitation.bride_name}.`}
        actions={
          <div className="flex flex-wrap items-center gap-2">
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
            <Button
              variant="outline"
              size="sm"
              onClick={() => (window.location.href = '/invitation/rsvps/export')}
            >
              <Download className="h-4 w-4" />
              Export CSV
            </Button>
            <Button
              variant="outline"
              size="sm"
              onClick={() => router.get('/invitation/guests')}
            >
              <Users className="h-4 w-4" />
              Kelola Tamu
            </Button>
          </div>
        }
      />

      {!invitation.is_published && (
        <Alert variant="destructive" className="mb-6">
          <AlertTriangle className="h-4 w-4" />
          <AlertDescription>
            Undangan belum dipublikasikan, jadi tamu belum bisa mengisi RSVP.
          </AlertDescription>
        </Alert>
      )}

      <RsvpSummaryCards summary={summary} />

      <div className="mt-6">
        <RsvpTable
          rsvps={rsvps.data}
          links={rsvps.links}
          onToggleHidden={(rsvp) =>
            router.put(
              `/invitation/rsvps/${rsvp.id}/hidden`,
              { is_hidden: !rsvp.is_hidden },
              { preserveScroll: true }
            )
          }
          emptyMessage={
            filter !== null
              ? 'Tidak ada RSVP dengan status ini.'
              : 'Belum ada RSVP masuk. Bagikan link undangan ke tamu untuk mulai menerima konfirmasi.'
          }
        />
      </div>

      <p className="mt-4 flex items-center gap-2 text-sm text-muted-foreground">
        <ExternalLink className="h-4 w-4" />
        Tamu mengisi RSVP dari halaman undangan publik, bukan dari dashboard ini.
      </p>
    </DashboardLayout>
  )
}