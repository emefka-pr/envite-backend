import { Link, router } from '@inertiajs/react'
import { useState } from 'react'
import {
  Eye,
  Heart,
  Mail,
  CheckCircle2,
  XCircle,
  HelpCircle,
  MessageSquare,
  Pencil,
  Plus,
  Check,
  Copy,
  ExternalLink,
  Users,
} from 'lucide-react'
import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
import { StatCard } from '@/features/dashboard/stat-card'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { invitationMetricsSchema } from '@/types'

export default function DashboardIndex({ metrics }: { metrics?: Record<string, unknown> }) {
  const m = invitationMetricsSchema.parse(metrics)
  const [copied, setCopied] = useState(false)

  const copyPreviewLink = async () => {
    const url = m.invitation?.preview_url
    if (!url) return

    try {
      await navigator.clipboard.writeText(url)
    } catch {
      const el = document.createElement('textarea')
      el.value = url
      el.style.position = 'fixed'
      el.style.opacity = '0'
      document.body.appendChild(el)
      el.select()
      document.execCommand('copy')
      document.body.removeChild(el)
    }

    setCopied(true)
    window.setTimeout(() => setCopied(false), 2000)
  }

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
          <div className="flex items-center gap-2">
            <Button
              variant={inv.is_published ? 'outline' : 'default'}
              onClick={() =>
                router.put(
                  '/invitation/publish',
                  { is_published: !inv.is_published },
                  { preserveScroll: true }
                )
              }
            >
              {inv.is_published ? (
                <>
                  <XCircle className="h-4 w-4" />
                  Unpublish
                </>
              ) : (
                <>
                  <CheckCircle2 className="h-4 w-4" />
                  Publish Invitation
                </>
              )}
            </Button>
            <Link href="/invitation/rsvps">
              <Button variant="outline">
                <MessageSquare className="h-4 w-4" />
                Lihat RSVP
              </Button>
            </Link>
            <Link href="/invitation/edit">
              <Button variant="outline">
                <Pencil className="h-4 w-4" />
                Edit Invitation
              </Button>
            </Link>
          </div>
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
          <div className="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-muted-foreground">
            <span>
              Template: <span className="font-medium text-foreground">{inv.template_name ?? '—'}</span>
            </span>
            <span aria-hidden>·</span>
            <span className="flex min-w-0 items-center gap-2">
              Link undangan:{' '}
              {inv.preview_url ? (
                <span className="truncate font-mono text-xs text-foreground">{inv.preview_url}</span>
              ) : (
                <span className="text-xs">belum ada — tambahkan tamu dulu</span>
              )}
            </span>
          </div>

          <div className="mt-3 flex flex-wrap items-center gap-2">
            <a href={inv.draft_preview_url} target="_blank" rel="noopener noreferrer">
              <Button type="button" variant={inv.is_published ? 'outline' : 'default'} size="sm">
                <Eye className="h-4 w-4" />
                Preview Undangan
              </Button>
            </a>
            {inv.preview_url ? (
              <>
                <Button type="button" variant="outline" size="sm" onClick={copyPreviewLink}>
                  {copied ? (
                    <>
                      <Check className="h-4 w-4" />
                      Tersalin
                    </>
                  ) : (
                    <>
                      <Copy className="h-4 w-4" />
                      Salin Link Tamu
                    </>
                  )}
                </Button>
                <a href={inv.preview_url} target="_blank" rel="noopener noreferrer">
                  <Button type="button" variant="outline" size="sm">
                    <ExternalLink className="h-4 w-4" />
                    Buka Undangan
                  </Button>
                </a>
              </>
            ) : (
              <Link href="/invitation/guests">
                <Button type="button" variant="outline" size="sm">
                  <Users className="h-4 w-4" />
                  Tambah Tamu
                </Button>
              </Link>
            )}
          </div>

          <p className="mt-3 text-xs text-muted-foreground">
            Preview memakai token bertanda tangan yang berlaku 1 jam dan tidak dihitung sebagai
            kunjungan tamu. Link yang dibagikan ke tamu tetap personal (satu kode per tamu).
          </p>
        </CardContent>
      </Card>

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <StatCard icon={Eye} label="Dibuka" value={String(inv.opened_count ?? 0)} description={`dari ${inv.guest_count ?? 0} tamu`} />
        <StatCard icon={Heart} label="Total RSVPs" value={String(m.rsvp_count)} description="All responses" />
        <StatCard icon={CheckCircle2} label="Attending" value={String(m.attending_count)} description={`${m.attending_guests ?? 0} guests in total`} />
        <StatCard icon={HelpCircle} label="Unsure" value={String(m.unsure_count)} description={`${m.declined_count} declined`} />
      </div>

      <p className="text-xs text-muted-foreground">
        {inv.guest_count ? `${inv.opened_count ?? 0} dari ${inv.guest_count} tamu sudah membuka undangan.` : ''}
      </p>
    </DashboardLayout>
  )
}
