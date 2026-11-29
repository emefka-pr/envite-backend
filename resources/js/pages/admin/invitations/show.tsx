import { router, Link } from '@inertiajs/react'
import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { CheckCircle2, Eye, XCircle } from 'lucide-react'
import { RsvpSummaryCards } from '@/features/rsvp/rsvp-summary'
import { RsvpTable } from '@/features/rsvp/rsvp-table'
import { useMediaUrl } from '@/lib/media'
import type { AdminInvitationDetail, Attendance, PaginationLink, RsvpRow, RsvpSummary, GiftAccount } from '@/types'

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
  const media = useMediaUrl()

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
            <div className="flex items-center gap-2">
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
          {invitation.draft_preview_url && (
            <div className="mt-4">
              <a href={invitation.draft_preview_url} target="_blank" rel="noopener noreferrer">
                <Button type="button" variant="outline" size="sm">
                  <Eye className="h-4 w-4" />
                  Preview Undangan
                </Button>
              </a>
            </div>
          )}
          <p className="mt-3 text-xs text-muted-foreground">
            Preview membuka tampilan undangan persis seperti dilihat tamu (termasuk draft). Token
            bertanda tangan berlaku 1 jam dan tidak dihitung sebagai kunjungan tamu.
          </p>
        </CardContent>
      </Card>

      <Card className="mb-6">
        <CardHeader>
          <CardTitle>Isi Undangan</CardTitle>
        </CardHeader>
        <CardContent className="space-y-8">
          <section className="space-y-4">
            <h3 className="text-sm font-semibold">Mempelai</h3>
            <dl className="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
              <Detail label="Nama Mempelai Pria" value={invitation.groom_name} />
              <Detail label="Panggilan Mempelai Pria" value={invitation.groom_nickname ?? '—'} />
              <Detail label="Orang Tua Mempelai Pria" value={invitation.groom_parents ?? '—'} />
              <Detail label="Nama Mempelai Wanita" value={invitation.bride_name} />
              <Detail label="Panggilan Mempelai Wanita" value={invitation.bride_nickname ?? '—'} />
              <Detail label="Orang Tua Mempelai Wanita" value={invitation.bride_parents ?? '—'} />
            </dl>
          </section>

          <section className="space-y-4">
            <h3 className="text-sm font-semibold">Acara</h3>
            <dl className="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
              <Detail label="Tanggal Akad" value={formatDateTime(invitation.akad_date)} />
              <Detail label="Lokasi Akad" value={invitation.akad_location ?? '—'} />
              <Detail label="Tanggal Resepsi" value={formatDateTime(invitation.resepsi_date)} />
              <Detail label="Lokasi Resepsi" value={invitation.resepsi_location ?? '—'} />
              <Detail label="Nama Venue" value={invitation.venue_name ?? '—'} />
              <Detail label="Zona Waktu" value={invitation.timezone ?? '—'} mono />
            </dl>
            {invitation.location_map_url && (
              <p className="text-sm">
                <span className="text-muted-foreground">Link Peta: </span>
                <a
                  href={invitation.location_map_url}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="break-all font-medium text-primary underline-offset-4 hover:underline"
                >
                  {invitation.location_map_url}
                </a>
              </p>
            )}
          </section>

          <section className="space-y-4">
            <h3 className="text-sm font-semibold">Cerita & Musik</h3>
            <dl className="grid grid-cols-1 gap-4 text-sm">
              <Detail label="Cerita Cinta" value={invitation.story ?? '—'} />
            </dl>
            {invitation.music_url && (
              <p className="text-sm">
                <span className="text-muted-foreground">Musik: </span>
                <a
                  href={invitation.music_url}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="break-all font-medium text-primary underline-offset-4 hover:underline"
                >
                  {invitation.music_url}
                </a>
              </p>
            )}
          </section>

          <section className="space-y-4">
            <h3 className="text-sm font-semibold">Tanda Kasih (Gift)</h3>
            <GiftDetails invitation={invitation} />
          </section>

          <section className="space-y-4">
            <h3 className="text-sm font-semibold">Media</h3>
            <MediaDetails invitation={invitation} media={media} />
          </section>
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

function formatDateTime(iso: string | null | undefined): string {
  if (!iso) return '—'
  const date = new Date(iso)
  if (Number.isNaN(date.getTime())) return '—'
  // The backend sends ISO 8601 with the invitation's own UTC offset, so the
  // browser renders the same wall-clock time regardless of its timezone,
  // just without a timezone name (which would follow the browser instead).
  return new Intl.DateTimeFormat('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  }).format(date)
}

function formatGiftAccount(account: GiftAccount, index: number): string {
  const parts = [
    account.label || (account.type === 'ewallet' ? 'E-Wallet' : 'Bank'),
    account.bank_name,
    account.account_number,
    `a.n. ${account.account_holder}`,
  ].filter(Boolean)
  return parts.join(' · ') || `Gift ${index + 1}`
}

function GiftDetails({ invitation }: { invitation: AdminInvitationDetail }) {
  const accounts = invitation.gift_accounts ?? []
  const hasGift = accounts.length > 0 || Boolean(invitation.gift_address)

  if (!hasGift) {
    return <p className="text-sm text-muted-foreground">—</p>
  }

  return (
    <div className="space-y-3">
      {accounts.length > 0 && (
        <ul className="grid grid-cols-1 gap-3 text-sm md:grid-cols-2">
          {accounts.map((account, index) => (
            <li key={index} className="rounded-md border p-3">
              <p className="font-medium">{formatGiftAccount(account, index)}</p>
              <p className="mt-1 font-mono text-xs text-muted-foreground">
                {account.bank_name} · {account.account_number} · {account.account_holder}
              </p>
            </li>
          ))}
        </ul>
      )}
      {invitation.gift_address && (
        <p className="whitespace-pre-wrap text-sm">
          <span className="text-muted-foreground">Alamat: </span>
          {invitation.gift_address}
        </p>
      )}
    </div>
  )
}

function MediaDetails({
  invitation,
  media,
}: {
  invitation: AdminInvitationDetail
  media: (path: string | null | undefined) => string | null
}) {
  const gallery = invitation.gallery ?? []
  const coverUrl = media(invitation.cover_image)
  const groomPhotoUrl = media(invitation.groom_photo)
  const bridePhotoUrl = media(invitation.bride_photo)
  const galleryUrls = gallery.map((path) => media(path)).filter((url): url is string => url !== null)

  if (!coverUrl && !groomPhotoUrl && !bridePhotoUrl && galleryUrls.length === 0) {
    return <p className="text-sm text-muted-foreground">—</p>
  }

  return (
    <div className="space-y-4">
      {(groomPhotoUrl || bridePhotoUrl) && (
        <div className="space-y-2">
          <p className="text-sm text-muted-foreground">Foto Mempelai</p>
          <div className="grid grid-cols-2 gap-3 max-w-md">
            {groomPhotoUrl && (
              <figure className="space-y-1">
                <a href={groomPhotoUrl} target="_blank" rel="noopener noreferrer">
                  <img
                    src={groomPhotoUrl}
                    alt={`Foto mempelai pria ${invitation.groom_name}`}
                    className="aspect-square w-full rounded-full border object-cover object-top"
                  />
                </a>
                <figcaption className="text-xs text-muted-foreground">Pria · {invitation.groom_name}</figcaption>
              </figure>
            )}
            {bridePhotoUrl && (
              <figure className="space-y-1">
                <a href={bridePhotoUrl} target="_blank" rel="noopener noreferrer">
                  <img
                    src={bridePhotoUrl}
                    alt={`Foto mempelai wanita ${invitation.bride_name}`}
                    className="aspect-square w-full rounded-full border object-cover object-top"
                  />
                </a>
                <figcaption className="text-xs text-muted-foreground">Wanita · {invitation.bride_name}</figcaption>
              </figure>
            )}
          </div>
        </div>
      )}
      {coverUrl && (
        <figure className="space-y-2">
          <figcaption className="text-sm text-muted-foreground">Cover</figcaption>
          <a href={coverUrl} target="_blank" rel="noopener noreferrer">
            <img
              src={coverUrl}
              alt={`Cover undangan ${invitation.groom_name} & ${invitation.bride_name}`}
              className="h-48 w-full max-w-md rounded-md border object-cover"
            />
          </a>
        </figure>
      )}
      {galleryUrls.length > 0 && (
        <div className="space-y-2">
          <p className="text-sm text-muted-foreground">Galeri ({galleryUrls.length})</p>
          <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            {galleryUrls.map((url, index) => (
              <a key={index} href={url} target="_blank" rel="noopener noreferrer">
                <img
                  src={url}
                  alt={`Foto galeri ${index + 1} undangan ${invitation.groom_name} & ${invitation.bride_name}`}
                  className="aspect-square w-full rounded-md border object-cover"
                />
              </a>
            ))}
          </div>
        </div>
      )}
    </div>
  )
}