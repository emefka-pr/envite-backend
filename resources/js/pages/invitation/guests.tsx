import { useForm, router, usePage } from '@inertiajs/react'
import { useMemo, useState } from 'react'
import { Check, Copy, Download, MessageCircle, Trash2, UserPlus, Users, Upload } from 'lucide-react'
import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
import { ActionMenu, type ActionMenuItem } from '@/components/shared/action-menu'
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card'
import { Label } from '@/components/ui/label'
import { Input } from '@/components/ui/input'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { AlertTriangle } from 'lucide-react'
import type { GuestRow, InertiaSharedProps } from '@/types'
import { DEFAULT_WHATSAPP_TEMPLATE, buildWhatsAppMessage, whatsappUrl } from '@/lib/whatsapp'

interface GuestsPageProps {
  invitation: {
    slug: string
    groom_name: string
    bride_name: string
    is_published: boolean
    whatsapp_template?: string | null
  }
  guests: GuestRow[]
  frontend_url: string
}

export default function InvitationGuestsPage({ invitation, guests }: GuestsPageProps) {
  const { flash } = usePage<InertiaSharedProps>().props
  const [copiedId, setCopiedId] = useState<number | null>(null)
  const [onlyUnopened, setOnlyUnopened] = useState(false)

  const visibleGuests = onlyUnopened ? guests.filter((g) => !g.has_opened) : guests
  const openedCount = guests.filter((g) => g.has_opened).length

  const { data, setData, post, processing, errors, reset } = useForm({
    name: '',
    phone: '',
  })

  const importForm = useForm({ names: '' })

  // `rows` is validated server-side, so it is not part of the form shape but
  // can still come back as a validation error key.
  const importErrors = importForm.errors as Record<string, string | undefined>

  const template = invitation.whatsapp_template || DEFAULT_WHATSAPP_TEMPLATE
  const coupleName = `${invitation.groom_name} & ${invitation.bride_name}`

  const previewRows = useMemo(() => {
    return importForm.data.names
      .split(/\r\n|\r|\n/)
      .map((line) => line.trim())
      .filter(Boolean)
      .map((line) => {
        const [name, phone] = line.split(',').map((part) => part.trim())
        return { name, phone: phone ?? '' }
      })
  }, [importForm.data.names])

  const addGuest = (e: React.FormEvent) => {
    e.preventDefault()
    post('/invitation/guests', {
      onSuccess: () => reset(),
    })
  }

  const submitImport = (e: React.FormEvent) => {
    e.preventDefault()
    importForm.post('/invitation/guests/import', {
      preserveScroll: true,
      onSuccess: () => importForm.reset(),
    })
  }

  const deleteGuest = (guest: GuestRow) => {
    if (!window.confirm(`Hapus tamu "${guest.name}"?`)) return
    router.delete(`/invitation/guests/${guest.id}`, { preserveScroll: true })
  }

  const copyLink = async (guest: GuestRow) => {
    try {
      await navigator.clipboard.writeText(guest.share_link)
    } catch {
      const el = document.createElement('textarea')
      el.value = guest.share_link
      el.style.position = 'fixed'
      el.style.opacity = '0'
      document.body.appendChild(el)
      el.select()
      document.execCommand('copy')
      document.body.removeChild(el)
    }
    setCopiedId(guest.id)
    window.setTimeout(() => setCopiedId(null), 2000)
  }

  const buildMessage = (guest: GuestRow) =>
    buildWhatsAppMessage(template, {
      guestName: guest.name,
      coupleName,
      link: guest.share_link,
    })

  const guestActions = (guest: GuestRow): ActionMenuItem[] => [
    {
      label: 'Kirim WhatsApp',
      icon: MessageCircle,
      onSelect: () => window.open(whatsappUrl(guest.phone, buildMessage(guest)), '_blank', 'noopener,noreferrer'),
    },
    { label: 'Salin Link', icon: Copy, onSelect: () => void copyLink(guest) },
    {
      label: 'Hapus',
      icon: Trash2,
      variant: 'destructive',
      onSelect: () => deleteGuest(guest),
    },
  ]

  return (
    <DashboardLayout title="Guests & RSVPs">
      <PageHeader
        title="Tamu Undangan"
        description="Kelola tamu dan bagikan link undangan personal."
        actions={
          <div className="flex flex-wrap items-center gap-2">
            <Button
              variant="outline"
              size="sm"
              onClick={() => (window.location.href = '/invitation/guests/export')}
            >
              <Download className="h-4 w-4" />
              Export CSV
            </Button>
            <Button
              variant={onlyUnopened ? 'default' : 'outline'}
              size="sm"
              onClick={() => setOnlyUnopened((v) => !v)}
            >
              {onlyUnopened ? 'Tampilkan Semua' : 'Belum Dibuka'}
            </Button>
            <span className="text-xs text-muted-foreground">
              {openedCount} dari {guests.length} tamu sudah membuka undangan
            </span>
          </div>
        }
      />

      {flash.success && (
        <Alert className="mb-6 border-emerald-200 bg-emerald-50 text-emerald-800">
          <Check className="h-4 w-4" />
          <AlertDescription>{flash.success}</AlertDescription>
        </Alert>
      )}

      {!invitation.is_published && (
        <Alert variant="destructive" className="mb-6">
          <AlertTriangle className="h-4 w-4" />
          <AlertDescription>
            Undangan belum dipublikasikan, jadi tamu belum bisa membuka link.
          </AlertDescription>
        </Alert>
      )}

      <div className="mb-6 grid gap-6 lg:grid-cols-2">
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <UserPlus className="h-5 w-5" />
              Tambah Tamu
            </CardTitle>
            <CardDescription>Tambahkan satu tamu beserta nomor WhatsApp (opsional).</CardDescription>
          </CardHeader>
          <CardContent>
            <form onSubmit={addGuest} className="space-y-4">
              <div className="space-y-3">
                <Label htmlFor="guest-name">Nama Tamu</Label>
                <Input
                  id="guest-name"
                  value={data.name}
                  onChange={(e) => setData('name', e.target.value)}
                  placeholder="cth. Ahmad Fauzi"
                  error={errors.name}
                />
                {errors.name && <p className="text-xs text-destructive">{errors.name}</p>}
              </div>
              <div className="space-y-3">
                <Label htmlFor="guest-phone">Nomor WhatsApp (opsional)</Label>
                <Input
                  id="guest-phone"
                  value={data.phone}
                  onChange={(e) => setData('phone', e.target.value)}
                  placeholder="0812xxxxxxx"
                  error={errors.phone}
                />
                {errors.phone && <p className="text-xs text-destructive">{errors.phone}</p>}
              </div>
              <Button type="submit" disabled={processing || data.name.trim() === ''}>
                <UserPlus className="h-4 w-4" />
                Tambah
              </Button>
            </form>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <Upload className="h-5 w-5" />
              Impor Massal
            </CardTitle>
            <CardDescription>
              Tempel daftar nama, satu per baris. Format opsional: <code>Nama, 0812xxx</code>. Maks 500.
            </CardDescription>
          </CardHeader>
          <CardContent>
            <form onSubmit={submitImport} className="space-y-4">
              <textarea
                value={importForm.data.names}
                onChange={(e) => importForm.setData('names', e.target.value)}
                rows={6}
                placeholder={'Ahmad Fauzi, 08123456789\nSiti Nurhaliza'}
                className="flex w-full rounded-md border border-input bg-card px-3 py-2 font-mono text-xs placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
              />
              {importForm.errors.names && (
                <p className="text-xs text-destructive">{importForm.errors.names}</p>
              )}
              {importErrors.rows && (
                <p className="text-xs text-destructive">{importErrors.rows}</p>
              )}

              {previewRows.length > 0 && (
                <div className="rounded-lg border bg-muted/40 p-3">
                  <p className="text-xs font-medium">
                    Pratinjau: {previewRows.length} nama
                    {previewRows.length > 500 && ' (melebihi batas 500)'}
                  </p>
                  <ul className="mt-2 max-h-32 space-y-1 overflow-y-auto text-xs text-muted-foreground">
                    {previewRows.slice(0, 20).map((row, i) => (
                      <li key={`${row.name}-${i}`}>
                        {row.name}
                        {row.phone ? ` · ${row.phone}` : ''}
                      </li>
                    ))}
                    {previewRows.length > 20 && <li>…dan {previewRows.length - 20} lainnya</li>}
                  </ul>
                </div>
              )}

              <Button
                type="submit"
                disabled={importForm.processing || previewRows.length === 0 || previewRows.length > 500}
              >
                <Upload className="h-4 w-4" />
                Impor {previewRows.length || ''} Tamu
              </Button>
            </form>
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardHeader>
          <CardTitle className="flex items-center gap-2">
            <Users className="h-5 w-5" />
            Daftar Tamu ({guests.length})
          </CardTitle>
          <CardDescription>
            Kirim undangan lewat WhatsApp atau salin link personalnya.
          </CardDescription>
        </CardHeader>
        <CardContent>
          {guests.length === 0 ? (            <div className="flex flex-col items-center py-10 text-center">
              <Users className="mb-3 h-10 w-10 text-muted-foreground" />
              <p className="text-sm text-muted-foreground">
                Belum ada tamu. Tambahkan satu per satu atau tempel daftar untuk impor massal.
              </p>
            </div>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="border-b text-left text-muted-foreground">
                    <th className="pb-3 pr-4 font-medium">Nama</th>
                    <th className="pb-3 pr-4 font-medium">WhatsApp</th>
                    <th className="pb-3 pr-4 font-medium">Status</th>
                    <th className="pb-3 pr-4 font-medium">Dibuka</th>
                    <th className="pb-3 pr-4 font-medium">Link Undangan</th>
                    <th className="pb-3 font-medium">Action</th>
                  </tr>
                </thead>
                <tbody>
                  {visibleGuests.map((guest) => (
                    <tr key={guest.id} className="border-b last:border-0">
                      <td className="py-3 pr-4 font-medium">{guest.name}</td>
                      <td className="py-3 pr-4">{guest.phone ?? '—'}</td>
                      <td className="py-3 pr-4">
                        {guest.is_attending === null ? (
                          <Badge variant="secondary">Belum Konfirmasi</Badge>
                        ) : guest.is_attending ? (
                          <Badge className="border-transparent bg-emerald-600 text-white">Hadir</Badge>
                        ) : (
                          <Badge variant="destructive">Tidak Hadir</Badge>
                        )}
                      </td>
                      <td className="py-3 pr-4">
                        {guest.has_opened ? (
                          <Badge className="border-transparent bg-emerald-600 text-white">
                            Sudah
                          </Badge>
                        ) : (
                          <Badge variant="secondary">Belum</Badge>
                        )}
                        {guest.first_opened_at && (
                          <span className="ml-2 text-xs text-muted-foreground">
                            {guest.first_opened_at}
                          </span>
                        )}
                      </td>
                      <td className="py-3 pr-4">
                        <span className="inline-block max-w-[200px] truncate align-middle font-mono text-xs text-muted-foreground">
                          {guest.share_link}
                        </span>
                        {copiedId === guest.id && (
                          <span className="ml-2 text-xs text-emerald-600">Tersalin</span>
                        )}
                      </td>
                      <td className="py-3">
                        <ActionMenu items={guestActions(guest)} />
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </CardContent>
      </Card>
    </DashboardLayout>
  )
}