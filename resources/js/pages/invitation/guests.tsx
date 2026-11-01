import { useForm, router, usePage } from '@inertiajs/react'
import { useState } from 'react'
import { Copy, Check, Trash2, UserPlus, Users } from 'lucide-react'
import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card'
import { Label } from '@/components/ui/label'
import { Input } from '@/components/ui/input'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { AlertTriangle } from 'lucide-react'
import type { GuestRow, InertiaSharedProps } from '@/types'

interface GuestsPageProps {
  invitation: {
    slug: string
    is_published: boolean
  }
  guests: GuestRow[]
  frontend_url: string
}

export default function InvitationGuestsPage({ invitation, guests }: GuestsPageProps) {
  const { flash } = usePage<InertiaSharedProps>().props
  const [copiedId, setCopiedId] = useState<number | null>(null)

  const { data, setData, post, processing, errors, reset } = useForm({
    name: '',
  })

  const addGuest = (e: React.FormEvent) => {
    e.preventDefault()
    post('/invitation/guests', {
      onSuccess: () => reset(),
    })
  }

  const deleteGuest = (e: React.MouseEvent, guest: GuestRow) => {
    e.preventDefault()
    if (!window.confirm(`Hapus tamu "${guest.name}"?`)) return
    router.delete(`/invitation/guests/${guest.id}`)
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

  return (
    <DashboardLayout title="Guests & RSVPs">
      <PageHeader
        title="Guests & RSVPs"
        description="Undangan Anda bersifat privat — tambahkan tamu untuk membuat link undangan yang aman."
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
            Undangan belum dipublikasikan oleh admin. Tamu belum dapat membuka link sampai undangan aktif.
          </AlertDescription>
        </Alert>
      )}

      <Card className="mb-6">
        <CardHeader>
          <CardTitle className="flex items-center gap-2">
            <UserPlus className="h-5 w-5" />
            Tambah Tamu
          </CardTitle>
          <CardDescription>
            Setiap tamu akan mendapatkan link unik dengan kode acak — nama tidak akan muncul di URL.
          </CardDescription>
        </CardHeader>
        <CardContent>
          <form onSubmit={addGuest} className="flex flex-col gap-4 sm:flex-row sm:items-end">
            <div className="flex-1">
              <Label htmlFor="guest-name" className="mb-2 block">
                Nama Tamu
              </Label>
              <Input
                id="guest-name"
                value={data.name}
                onChange={(e) => setData('name', e.target.value)}
                placeholder="cth. Ahmad Fauzi"
              />
              {errors.name && <p className="mt-1 text-sm text-destructive">{errors.name}</p>}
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
            <Users className="h-5 w-5" />
            Daftar Tamu
          </CardTitle>
          <CardDescription>
            Salin link undangan untuk masing-masing tamu lalu bagikan.
          </CardDescription>
        </CardHeader>
        <CardContent>
          {guests.length === 0 ? (
            <div className="flex flex-col items-center py-10 text-center">
              <Users className="mb-3 h-10 w-10 text-muted-foreground" />
              <p className="text-sm text-muted-foreground">
                Belum ada tamu. Tambahkan tamu pertama untuk mulai membagikan undangan.
              </p>
            </div>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="border-b text-left text-muted-foreground">
                    <th className="pb-3 pr-4 font-medium">Nama</th>
                    <th className="pb-3 pr-4 font-medium">Status</th>
                    <th className="pb-3 pr-4 font-medium">Link Undangan</th>
                    <th className="pb-3 font-medium">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  {guests.map((guest) => (
                    <tr key={guest.id} className="border-b last:border-0">
                      <td className="py-3 pr-4 font-medium">{guest.name}</td>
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
                        <span className="inline-block max-w-[220px] truncate align-middle font-mono text-xs text-muted-foreground">
                          {guest.share_link}
                        </span>
                        <Button
                          variant="outline"
                          size="sm"
                          className="ml-2"
                          onClick={() => copyLink(guest)}
                        >
                          {copiedId === guest.id ? (
                            <>
                              <Check className="h-3 w-3" /> Tersalin
                            </>
                          ) : (
                            <>
                              <Copy className="h-3 w-3" /> Salin
                            </>
                          )}
                        </Button>
                      </td>
                      <td className="py-3">
                        <Button
                          variant="ghost"
                          size="icon"
                          className="text-destructive hover:bg-destructive/10"
                          onClick={(e) => deleteGuest(e, guest)}
                          aria-label={`Hapus ${guest.name}`}
                        >
                          <Trash2 className="h-4 w-4" />
                        </Button>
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