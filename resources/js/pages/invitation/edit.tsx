import { useForm } from '@inertiajs/react'
import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card'
import { Label } from '@/components/ui/label'
import { Input } from '@/components/ui/input'
import { Button } from '@/components/ui/button'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { AlertCircle } from 'lucide-react'
import { Separator } from '@/components/ui/separator'
import { ImagePlus, Upload } from 'lucide-react'
import type { InvitationData } from '@/types'

interface EditPageProps {
  invitation: InvitationData
}

export default function InvitationEditPage({ invitation }: EditPageProps) {
  const { data, setData, put, processing, errors } = useForm({
    groom_name: invitation.groom_name ?? '',
    bride_name: invitation.bride_name ?? '',
    groom_nickname: invitation.groom_nickname ?? '',
    bride_nickname: invitation.bride_nickname ?? '',
    akad_date: invitation.akad_date ?? '',
    akad_location: invitation.akad_location ?? '',
    resepsi_date: invitation.resepsi_date ?? '',
    resepsi_location: invitation.resepsi_location ?? '',
    location_map_url: invitation.location_map_url ?? '',
    story: invitation.story ?? '',
    music_url: invitation.music_url ?? '',
  })

  const coverForm = useForm<{ cover: File | null }>({ cover: null })

  const galleryForm = useForm<{ gallery: File[] }>({ gallery: [] })

  const submit = (e: React.FormEvent) => {
    e.preventDefault()
    put('/invitation')
  }

  const submitCover = (e: React.FormEvent) => {
    e.preventDefault()
    if (!coverForm.data.cover) return
    coverForm.post('/invitation/cover', { forceFormData: true })
  }

  const submitGallery = (e: React.FormEvent) => {
    e.preventDefault()
    if (galleryForm.data.gallery.length === 0) return
    galleryForm.post('/invitation/gallery', { forceFormData: true })
  }

  return (
    <DashboardLayout title="My Invitation">
      <PageHeader
        title="My Invitation"
        description="Edit your invitation details and manage media."
      />

      <form onSubmit={submit} className="space-y-6 max-w-3xl">
        {Object.keys(errors).length > 0 && (
          <Alert variant="destructive">
            <AlertCircle className="h-4 w-4" />
            <AlertDescription>Please fix the errors below.</AlertDescription>
          </Alert>
        )}

        <Card>
          <CardHeader>
            <CardTitle>Couple</CardTitle>
            <CardDescription>Full names and nicknames.</CardDescription>
          </CardHeader>
          <CardContent className="space-y-4">
            <div className="grid gap-4 sm:grid-cols-2">
              <div className="space-y-3">
                <Label htmlFor="groom_name">Groom Name</Label>
                <Input
                  id="groom_name"
                  value={data.groom_name}
                  onChange={(e) => setData('groom_name', e.target.value)}
                  error={errors.groom_name}
                  disabled={processing}
                />
                {errors.groom_name && <p className="text-xs text-destructive">{errors.groom_name}</p>}
              </div>
              <div className="space-y-3">
                <Label htmlFor="bride_name">Bride Name</Label>
                <Input
                  id="bride_name"
                  value={data.bride_name}
                  onChange={(e) => setData('bride_name', e.target.value)}
                  error={errors.bride_name}
                  disabled={processing}
                />
                {errors.bride_name && <p className="text-xs text-destructive">{errors.bride_name}</p>}
              </div>
              <div className="space-y-3">
                <Label htmlFor="groom_nickname">Groom Nickname</Label>
                <Input
                  id="groom_nickname"
                  value={data.groom_nickname}
                  onChange={(e) => setData('groom_nickname', e.target.value)}
                  disabled={processing}
                />
              </div>
              <div className="space-y-3">
                <Label htmlFor="bride_nickname">Bride Nickname</Label>
                <Input
                  id="bride_nickname"
                  value={data.bride_nickname}
                  onChange={(e) => setData('bride_nickname', e.target.value)}
                  disabled={processing}
                />
              </div>
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>Events</CardTitle>
            <CardDescription>Akad and resepsi schedule &amp; locations.</CardDescription>
          </CardHeader>
          <CardContent className="space-y-4">
            <div className="grid gap-4 sm:grid-cols-2">
              <div className="space-y-3">
                <Label htmlFor="akad_date">Akad Date</Label>
                <Input
                  id="akad_date"
                  type="datetime-local"
                  value={data.akad_date}
                  onChange={(e) => setData('akad_date', e.target.value)}
                  disabled={processing}
                />
              </div>
              <div className="space-y-3">
                <Label htmlFor="akad_location">Akad Location</Label>
                <Input
                  id="akad_location"
                  value={data.akad_location}
                  onChange={(e) => setData('akad_location', e.target.value)}
                  disabled={processing}
                />
              </div>
              <div className="space-y-3">
                <Label htmlFor="resepsi_date">Resepsi Date</Label>
                <Input
                  id="resepsi_date"
                  type="datetime-local"
                  value={data.resepsi_date}
                  onChange={(e) => setData('resepsi_date', e.target.value)}
                  disabled={processing}
                />
              </div>
              <div className="space-y-3">
                <Label htmlFor="resepsi_location">Resepsi Location</Label>
                <Input
                  id="resepsi_location"
                  value={data.resepsi_location}
                  onChange={(e) => setData('resepsi_location', e.target.value)}
                  disabled={processing}
                />
              </div>
            </div>
            <div className="space-y-3">
              <Label htmlFor="location_map_url">Map URL</Label>
              <Input
                id="location_map_url"
                type="url"
                placeholder="https://maps.google.com/..."
                value={data.location_map_url}
                onChange={(e) => setData('location_map_url', e.target.value)}
                error={errors.location_map_url}
                disabled={processing}
              />
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>Story &amp; Music</CardTitle>
          </CardHeader>
          <CardContent className="space-y-4">
            <div className="space-y-3">
              <Label htmlFor="story">Story</Label>
              <textarea
                id="story"
                value={data.story}
                onChange={(e) => setData('story', e.target.value)}
                disabled={processing}
                rows={4}
                className="flex w-full rounded-md border border-input bg-card px-3 py-2 text-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50"
              />
            </div>
            <div className="space-y-3">
              <Label htmlFor="music_url">Music URL</Label>
              <Input
                id="music_url"
                type="url"
                value={data.music_url}
                onChange={(e) => setData('music_url', e.target.value)}
                error={errors.music_url}
                disabled={processing}
              />
            </div>
          </CardContent>
        </Card>

        <Button type="submit" loading={processing}>
          Save Changes
        </Button>
      </form>

      <Separator className="my-8 max-w-3xl" />

      <div className="grid gap-6 max-w-3xl">
        <Card>
          <CardHeader>
            <CardTitle>Cover Image</CardTitle>
            <CardDescription>Main photo of the invitation (max 5MB).</CardDescription>
          </CardHeader>
          <CardContent>
            {invitation.cover_image && (
              <img
                src={`/storage/${invitation.cover_image}`}
                alt="Cover"
                className="mb-4 h-40 w-auto rounded-lg border object-cover"
              />
            )}
            <form onSubmit={submitCover} className="flex items-center gap-3">
              <input
                id="cover"
                type="file"
                accept="image/*"
                onChange={(e) => coverForm.setData('cover', e.target.files?.[0] ?? null)}
                className="text-sm file:mr-3 file:border-0 file:bg-muted file:px-3 file:py-2 file:rounded-md file:text-sm file:cursor-pointer"
              />
              <Button type="submit" size="sm" loading={coverForm.processing} disabled={!coverForm.data.cover}>
                <ImagePlus className="h-4 w-4" />
                Upload Cover
              </Button>
            </form>
            {coverForm.errors.cover && (
              <p className="text-xs text-destructive mt-2">{coverForm.errors.cover}</p>
            )}
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>Gallery</CardTitle>
            <CardDescription>
              Multiple photos (max 5MB each). Uploaded photos are appended, not replaced.
            </CardDescription>
          </CardHeader>
          <CardContent>
            {invitation.gallery.length > 0 && (
              <div className="grid grid-cols-3 sm:grid-cols-5 gap-3 mb-4">
                {invitation.gallery.map((path) => (
                  <img
                    key={path}
                    src={`/storage/${path}`}
                    alt="Gallery"
                    className="aspect-square w-full rounded-lg border object-cover"
                  />
                ))}
              </div>
            )}
            <form onSubmit={submitGallery} className="flex items-center gap-3">
              <input
                id="gallery"
                type="file"
                accept="image/*"
                multiple
                onChange={(e) => galleryForm.setData('gallery', Array.from(e.target.files ?? []))}
                className="text-sm file:mr-3 file:border-0 file:bg-muted file:px-3 file:py-2 file:rounded-md file:text-sm file:cursor-pointer"
              />
              <Button
                type="submit"
                size="sm"
                loading={galleryForm.processing}
                disabled={galleryForm.data.gallery.length === 0}
              >
                <Upload className="h-4 w-4" />
                Upload Photos
              </Button>
            </form>
            {galleryForm.errors.gallery && (
              <p className="text-xs text-destructive mt-2">{galleryForm.errors.gallery}</p>
            )}
          </CardContent>
        </Card>
      </div>
    </DashboardLayout>
  )
}
