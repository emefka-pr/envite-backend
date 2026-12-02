import { useForm, router } from '@inertiajs/react'
import { useState } from 'react'
import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card'
import { Label } from '@/components/ui/label'
import { Input } from '@/components/ui/input'
import { DateTimePicker } from '@/components/ui/datetime-picker'
import { Combobox } from '@/components/ui/combobox'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { AlertCircle } from 'lucide-react'
import { Separator } from '@/components/ui/separator'
import { CheckCircle2, ImageOff, LayoutTemplate, XCircle } from 'lucide-react'
import { TemplateGallery } from '@/features/templates/template-gallery'
import { GiftAccountsField } from '@/features/invitation/gift-accounts-field'
import { CoverImageUploader } from '@/features/invitation/cover-image-uploader'
import { GalleryUploader } from '@/features/invitation/gallery-uploader'
import { SinglePhotoUploader } from '@/features/invitation/single-photo-uploader'
import { useMediaUrl } from '@/lib/media'
import type { InvitationData, OrderInfo, TemplateOption } from '@/types'

interface EditPageProps {
    invitation: InvitationData
    templates: TemplateOption[]
    order?: OrderInfo | null
}

export default function InvitationEditPage({ invitation, templates, order }: EditPageProps) {
    const media = useMediaUrl()
    const [changingTemplate, setChangingTemplate] = useState(false)
    const [publishing, setPublishing] = useState(false)

    const { data, setData, put, processing, errors } = useForm({
        groom_name: invitation.groom_name ?? '',
        bride_name: invitation.bride_name ?? '',
        groom_nickname: invitation.groom_nickname ?? '',
        bride_nickname: invitation.bride_nickname ?? '',
        groom_parents: invitation.groom_parents ?? '',
        bride_parents: invitation.bride_parents ?? '',
        akad_date: invitation.akad_date ?? '',
        akad_location: invitation.akad_location ?? '',
        resepsi_date: invitation.resepsi_date ?? '',
        resepsi_location: invitation.resepsi_location ?? '',
        venue_name: invitation.venue_name ?? '',
        location_map_url: invitation.location_map_url ?? '',
        story: invitation.story ?? '',
        music_url: invitation.music_url ?? '',
        timezone: invitation.timezone ?? 'Asia/Jakarta',
        expired_at: invitation.expired_at ?? '',
        gift_accounts: invitation.gift_accounts ?? [],
        gift_address: invitation.gift_address ?? '',
    })

    const templateForm = useForm<{ template_id: string }>({
        template_id: invitation.template ? String(invitation.template.id) : '',
    })

    const submit = (e: React.FormEvent) => {
        e.preventDefault()
        put('/invitation')
    }

    const submitTemplate = (e: React.FormEvent) => {
        e.preventDefault()
        if (!templateForm.data.template_id) return
        templateForm.put('/invitation', {
            onSuccess: () => setChangingTemplate(false),
        })
    }

    const templateChanged = templateForm.data.template_id !== String(invitation.template?.id ?? '')

    const setPublished = (published: boolean) => {
        router.put(
            '/invitation/publish',
            { is_published: published },
            {
                preserveScroll: true,
                onStart: () => setPublishing(true),
                onFinish: () => setPublishing(false),
            }
        )
    }

    return (
        <DashboardLayout title="My Invitation">
            <PageHeader
                title="My Invitation"
                description="Edit your invitation details and manage media."
            />

            <Card className="mb-6">
                <CardHeader>
                    <div className="flex items-start justify-between gap-3">
                        <div className="space-y-1.5">
                            <CardTitle>Visibility</CardTitle>
                            <CardDescription>
                                Draft invitations cannot be opened by guests.
                                {invitation.expired_at
                                    ? ` Guests cannot open it after ${invitation.expired_at}.`
                                    : ' No expiry date is set.'}
                            </CardDescription>
                        </div>
                        {invitation.is_published ? (
                            <Badge className="shrink-0 bg-emerald-600 hover:bg-emerald-600">
                                <CheckCircle2 className="h-3 w-3 mr-1" />
                                Published
                            </Badge>
                        ) : (
                            <Badge variant="secondary" className="shrink-0">
                                <XCircle className="h-3 w-3 mr-1" />
                                Draft
                            </Badge>
                        )}
                    </div>
                </CardHeader>
                <CardContent>
                    <Button
                        type="button"
                        variant={invitation.is_published ? 'outline' : 'default'}
                        size="sm"
                        loading={publishing}
                        onClick={() => setPublished(!invitation.is_published)}
                        disabled={!invitation.is_published && invitation.requires_payment}
                    >
                        {invitation.is_published ? (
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

                    {!invitation.is_published && invitation.requires_payment && (
                        <div className="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                            <p className="font-medium">
                                Template {invitation.template?.tier?.name ?? 'berbayar'} memerlukan pembayaran.
                            </p>
                            <p className="mt-1 text-amber-800">
                                {invitation.template?.tier
                                    ? `Tier ${invitation.template.tier.name} berharga Rp ${Number(
                                          invitation.template.tier.price
                                      ).toLocaleString('id-ID')} dan membuka semua template di tier ini atau di bawahnya. `
                                    : ''}
                                Undangan dapat dipublikasikan setelah pembayaran dikonfirmasi admin.
                            </p>
                            {order && (
                                <p className="mt-3 flex flex-wrap items-center gap-2">
                                    <span>
                                        Order #{order.id} · Rp {order.amount}
                                    </span>
                                    <Badge variant={order.status === 'paid' ? 'default' : 'secondary'}>
                                        {order.status}
                                    </Badge>
                                </p>
                            )}
                            {order?.status === 'paid' && (
                                <p className="mt-2 text-xs text-amber-800">
                                    Pembayaran sudah tercatat. Muat ulang halaman ini untuk memperbarui status.
                                </p>
                            )}
                        </div>
                    )}
                </CardContent>
            </Card>

            <Card className="mb-6">
                <CardHeader>
                    <div className="flex items-start justify-between gap-3">
                        <div className="space-y-1.5">
                            <CardTitle>Template</CardTitle>
                            <CardDescription>The design used by your invitation.</CardDescription>
                        </div>
                        {!changingTemplate && (
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                className="shrink-0"
                                onClick={() => setChangingTemplate(true)}
                            >
                                <LayoutTemplate className="h-4 w-4" />
                                Change Template
                            </Button>
                        )}
                    </div>
                </CardHeader>
                <CardContent className="space-y-4">
                    <div className="flex items-center gap-4">
                        <div className="h-20 w-28 shrink-0 overflow-hidden rounded-lg border bg-muted">
                            {invitation.template?.thumbnail ? (
                                <img
                                    src={media(invitation.template.thumbnail) ?? undefined}
                                    alt={invitation.template.name}
                                    className="h-full w-full object-cover"
                                />
                            ) : (
                                <div className="flex h-full w-full items-center justify-center text-muted-foreground">
                                    <ImageOff className="h-5 w-5" />
                                </div>
                            )}
                        </div>
                        <div className="min-w-0 space-y-1">
                            <p className="font-medium">{invitation.template?.name ?? 'No template'}</p>
                            <p className="text-xs text-muted-foreground">
                                {invitation.template
                                    ? 'Active template for this invitation.'
                                    : 'This invitation has no template assigned.'}
                            </p>
                        </div>
                    </div>

                    {changingTemplate && (
                        <form onSubmit={submitTemplate} className="space-y-4 border-t pt-4">
                            <TemplateGallery
                                templates={templates}
                                value={templateForm.data.template_id}
                                onSelect={(id) => templateForm.setData('template_id', id)}
                                disabled={templateForm.processing}
                            />
                            {templateForm.errors.template_id && (
                                <p className="text-xs text-destructive">{templateForm.errors.template_id}</p>
                            )}
                            <div className="flex items-center gap-2">
                                <Button
                                    type="submit"
                                    loading={templateForm.processing}
                                    disabled={!templateChanged}
                                >
                                    Save Template
                                </Button>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={() => {
                                        templateForm.setData(
                                            'template_id',
                                            invitation.template ? String(invitation.template.id) : ''
                                        )
                                        templateForm.clearErrors()
                                        setChangingTemplate(false)
                                    }}
                                >
                                    Cancel
                                </Button>
                            </div>
                        </form>
                    )}
                </CardContent>
            </Card>

            <form onSubmit={submit} className="space-y-6">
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
                        <div className="grid gap-4 sm:grid-cols-3">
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
                                <Label htmlFor="groom_nickname">Groom Nickname</Label>
                                <Input
                                    id="groom_nickname"
                                    value={data.groom_nickname}
                                    onChange={(e) => setData('groom_nickname', e.target.value)}
                                    disabled={processing}
                                />
                            </div>
                            <div className="space-y-3">
                                <Label htmlFor="groom_parents">Groom Parents</Label>
                                <Input
                                    id="groom_parents"
                                    value={data.groom_parents}
                                    onChange={(e) => setData('groom_parents', e.target.value)}
                                    placeholder="Son of Mr. X & Mrs. Y"
                                    error={errors.groom_parents}
                                    disabled={processing}
                                />
                                {errors.groom_parents && (
                                    <p className="text-xs text-destructive">{errors.groom_parents}</p>
                                )}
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
                                <Label htmlFor="bride_nickname">Bride Nickname</Label>
                                <Input
                                    id="bride_nickname"
                                    value={data.bride_nickname}
                                    onChange={(e) => setData('bride_nickname', e.target.value)}
                                    disabled={processing}
                                />
                            </div>
                            <div className="space-y-3">
                                <Label htmlFor="bride_parents">Bride Parents</Label>
                                <Input
                                    id="bride_parents"
                                    value={data.bride_parents}
                                    onChange={(e) => setData('bride_parents', e.target.value)}
                                    placeholder="Daughter of Mr. X & Mrs. Y"
                                    error={errors.bride_parents}
                                    disabled={processing}
                                />
                                {errors.bride_parents && (
                                    <p className="text-xs text-destructive">{errors.bride_parents}</p>
                                )}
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
                                <DateTimePicker
                                    id="akad_date"
                                    value={data.akad_date}
                                    onChange={(value) => setData('akad_date', value)}
                                    error={errors.akad_date}
                                    disabled={processing}
                                />
                                {errors.akad_date && <p className="text-xs text-destructive">{errors.akad_date}</p>}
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
                                <DateTimePicker
                                    id="resepsi_date"
                                    value={data.resepsi_date}
                                    onChange={(value) => setData('resepsi_date', value)}
                                    error={errors.resepsi_date}
                                    disabled={processing}
                                />
                                {errors.resepsi_date && (
                                    <p className="text-xs text-destructive">{errors.resepsi_date}</p>
                                )}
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
                        <div className="space-y-3">
                            <Label htmlFor="venue_name">Nama Gedung / Venue (opsional)</Label>
                            <Input
                                id="venue_name"
                                value={data.venue_name}
                                onChange={(e) => setData('venue_name', e.target.value)}
                                placeholder="cth. Gedung Serbaguna Graha"
                                error={errors.venue_name}
                                disabled={processing}
                            />
                        </div>
                        <div className="space-y-3">
                            <Label htmlFor="expired_at">Expiry Date (opsional)</Label>
                            <Input
                                id="expired_at"
                                type="date"
                                value={data.expired_at}
                                onChange={(e) => setData('expired_at', e.target.value)}
                                error={errors.expired_at}
                                disabled={processing}
                            />
                            <p className="text-xs text-muted-foreground">
                                Kosongkan untuk auto-expiry (30 hari setelah resepsi saat publish).
                            </p>
                            {errors.expired_at && (
                                <p className="text-xs text-destructive">{errors.expired_at}</p>
                            )}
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
                            <Label htmlFor="timezone">Zona Waktu Acara</Label>
                            <Combobox
                                id="timezone"
                                value={data.timezone}
                                onChange={(v) => setData('timezone', v)}
                                disabled={processing}
                                searchable={false}
                                options={[
                                    { value: 'Asia/Jakarta', label: 'WIB — Asia/Jakarta (UTC+7)' },
                                    { value: 'Asia/Makassar', label: 'WITA — Asia/Makassar (UTC+8)' },
                                    { value: 'Asia/Jayapura', label: 'WIT — Asia/Jayapura (UTC+9)' },
                                ]}
                            />
                            <p className="text-xs text-muted-foreground">
                                Jam pada undangan ditampilkan sesuai zona ini, di perangkat mana pun.
                            </p>
                            {errors.timezone && <p className="text-xs text-destructive">{errors.timezone}</p>}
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
                            <p className="text-xs text-muted-foreground">
                                Gunakan link YouTube (audio saja) atau link file audio langsung (.mp3/.ogg/.wav). Contoh:{' '}
                                <span className="font-mono">https://youtu.be/xxxx</span>.
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Gift / Amplop Digital</CardTitle>
                        <CardDescription>
                            Opsional. Tampilkan rekening bank, e-wallet, atau alamat kirim kado di undangan.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <GiftAccountsField
                            value={data.gift_accounts}
                            onChange={(accounts) => setData('gift_accounts', accounts)}
                            errors={errors}
                            disabled={processing}
                        />

                        <div className="space-y-3">
                            <Label htmlFor="gift_address">Alamat Kirim Kado (opsional)</Label>
                            <Input
                                id="gift_address"
                                value={data.gift_address}
                                onChange={(e) => setData('gift_address', e.target.value)}
                                error={errors.gift_address}
                                disabled={processing}
                            />
                            <p className="text-xs text-muted-foreground">
                                Untuk tamu yang ingin mengirim kado fisik.
                            </p>
                            {errors.gift_address && (
                                <p className="text-xs text-destructive">{errors.gift_address}</p>
                            )}
                        </div>

                        <div className="space-y-3">
                            <Label>QRIS (opsional)</Label>
                            <SinglePhotoUploader
                                photoUrl={media(invitation.gift_qris_image)}
                                uploadUrl="/invitation/gift-qris"
                                deleteUrl="/invitation/gift-qris"
                                fieldName="qris"
                                label="QRIS"
                                activeLabel="QRIS aktif"
                            />
                        </div>
                    </CardContent>
                </Card>

                <Button type="submit" loading={processing}>
                    Save Changes
                </Button>
            </form>

            <Separator className="my-8" />

            <div className="space-y-6">
                <div>
                    <h2 className="text-lg font-semibold">Media</h2>
                    <p className="text-sm text-muted-foreground">
                        Cover dan galeri undangan. Pilih atau tarik foto, lalu periksa pratinjaunya sebelum
                        diunggah.
                    </p>
                </div>

                <div className="grid gap-6 xl:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Cover Image</CardTitle>
                            <CardDescription>
                                Foto utama undangan (maks. 5MB). Upload baru menggantikan cover lama.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <CoverImageUploader coverUrl={media(invitation.cover_image)} />
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Gallery</CardTitle>
                            <CardDescription>
                                Maksimal 12 foto, 5MB per foto. Foto baru ditambahkan, bukan menggantikan.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <GalleryUploader gallery={invitation.gallery} />
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Foto Mempelai Pria</CardTitle>
                            <CardDescription>
                                Foto portrait mempelai pria untuk section pasangan di undangan (maks. 5MB). Upload baru menggantikan foto lama.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <SinglePhotoUploader
                                photoUrl={media(invitation.groom_photo)}
                                uploadUrl="/invitation/groom-photo"
                                deleteUrl="/invitation/groom-photo"
                                fieldName="groom_photo"
                                label="Foto Mempelai Pria"
                                activeLabel="Foto mempelai pria aktif"
                            />
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Foto Mempelai Wanita</CardTitle>
                            <CardDescription>
                                Foto portrait mempelai wanita untuk section pasangan di undangan (maks. 5MB). Upload baru menggantikan foto lama.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <SinglePhotoUploader
                                photoUrl={media(invitation.bride_photo)}
                                uploadUrl="/invitation/bride-photo"
                                deleteUrl="/invitation/bride-photo"
                                fieldName="bride_photo"
                                label="Foto Mempelai Wanita"
                                activeLabel="Foto mempelai wanita aktif"
                            />
                        </CardContent>
                    </Card>
                </div>
            </div>
        </DashboardLayout>
    )
}
