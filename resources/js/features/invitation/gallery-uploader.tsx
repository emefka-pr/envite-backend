import { useEffect, useRef, useState, type FormEvent } from 'react'
import { router, useForm } from '@inertiajs/react'
import { ImagePlus, Plus, Trash2, Upload, X } from 'lucide-react'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Dropzone } from '@/components/ui/dropzone'
import { useMediaUrl } from '@/lib/media'
import { cn } from '@/lib/utils'
import {
    formatBytes,
    MAX_GALLERY_PHOTOS,
    MAX_IMAGE_BYTES,
    progressPercentage,
    validateImageFile,
} from './media-limits'
import { UploadProgress, UploadSuccess } from './upload-progress'

interface PendingPhoto {
    file: File
    url: string
}

interface GalleryUploaderProps {
    /** Stored gallery paths, in display order. */
    gallery: string[]
    maxPhotos?: number
}

/**
 * Multi-photo gallery picker with per-file previews, upload progress and a
 * staggered reveal for the photos that were just added.
 *
 * Picked files are held locally until "Upload Photos" is pressed; their object
 * URLs are what makes the preview instant. The server appends uploads, so the
 * component never removes existing photos while pending ones are waiting.
 */
export function GalleryUploader({ gallery, maxPhotos = MAX_GALLERY_PHOTOS }: GalleryUploaderProps) {
    const media = useMediaUrl()
    const form = useForm<{ gallery: File[] }>({ gallery: [] })

    const [pending, setPending] = useState<PendingPhoto[]>([])
    const [clientError, setClientError] = useState<string | null>(null)
    const [removingPath, setRemovingPath] = useState<string | null>(null)
    const [uploadedCount, setUploadedCount] = useState<number | null>(null)
    // Index from which newly uploaded photos should animate in.
    const [animateFrom, setAnimateFrom] = useState<number | null>(null)

    const pendingRef = useRef<PendingPhoto[]>([])

    const uploading = form.processing
    const percentage = progressPercentage(form.progress)
    const used = gallery.length + pending.length
    const remaining = Math.max(0, maxPhotos - used)
    const isFull = gallery.length >= maxPhotos
    const serverError = Object.values(form.errors)[0]

    useEffect(() => {
        pendingRef.current = pending
    }, [pending])

    // Pending previews are never uploaded if the customer navigates away.
    useEffect(
        () => () => {
            pendingRef.current.forEach((item) => URL.revokeObjectURL(item.url))
        },
        []
    )

    useEffect(() => {
        if (uploadedCount === null) return
        const timer = window.setTimeout(() => setUploadedCount(null), 5000)
        return () => window.clearTimeout(timer)
    }, [uploadedCount])

    useEffect(() => {
        if (animateFrom === null) return
        const timer = window.setTimeout(() => setAnimateFrom(null), 1500)
        return () => window.clearTimeout(timer)
    }, [animateFrom])

    const syncFormData = (next: PendingPhoto[]) => {
        setPending(next)
        form.setData(
            'gallery',
            next.map((item) => item.file)
        )
    }

    const handleFiles = (files: File[]) => {
        if (files.length === 0) return

        const slots = maxPhotos - gallery.length - pending.length
        if (slots <= 0) {
            setClientError(`Galeri sudah penuh (${maxPhotos} foto). Hapus salah satu foto dulu.`)
            return
        }

        const accepted: PendingPhoto[] = []
        const problems: string[] = []

        files.slice(0, slots).forEach((file) => {
            const message = validateImageFile(file)
            if (message) {
                problems.push(message)
                return
            }
            accepted.push({ file, url: URL.createObjectURL(file) })
        })

        if (files.length > slots) {
            problems.push(`Hanya ${slots} foto lagi yang bisa ditambahkan.`)
        }

        setClientError(problems[0] ?? null)

        if (accepted.length === 0) return

        setUploadedCount(null)
        syncFormData([...pending, ...accepted])
        form.clearErrors('gallery')
    }

    const removePending = (url: string) => {
        if (uploading) return

        const target = pending.find((item) => item.url === url)
        if (target) URL.revokeObjectURL(target.url)

        syncFormData(pending.filter((item) => item.url !== url))
    }

    const clearPending = () => {
        if (uploading) return

        pending.forEach((item) => URL.revokeObjectURL(item.url))
        syncFormData([])
        setClientError(null)
    }

    const submit = (event: FormEvent) => {
        event.preventDefault()
        if (pending.length === 0) return

        const count = pending.length
        const previousCount = gallery.length

        form.post('/invitation/gallery', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                pendingRef.current.forEach((item) => URL.revokeObjectURL(item.url))
                pendingRef.current = []
                syncFormData([])
                form.clearErrors()
                setClientError(null)
                setUploadedCount(count)
                setAnimateFrom(previousCount)
            },
        })
    }

    const removePhoto = (path: string) => {
        if (!window.confirm('Hapus foto ini dari galeri?')) return

        router.delete(`/invitation/gallery/${path}`, {
            preserveScroll: true,
            onStart: () => setRemovingPath(path),
            onFinish: () => setRemovingPath(null),
        })
    }

    return (
        <form onSubmit={submit} className="space-y-4">
            <div className="flex flex-wrap items-center gap-2">
                <Badge variant="secondary">
                    {gallery.length}/{maxPhotos} foto
                </Badge>
                {pending.length > 0 && (
                    <Badge variant="outline" className="border-primary/40 text-primary">
                        {pending.length} siap diunggah
                    </Badge>
                )}
                {!isFull && remaining > 0 && (
                    <span className="text-xs text-muted-foreground">Sisa {remaining} slot</span>
                )}
            </div>

            {gallery.length > 0 && (
                <div className="grid grid-cols-3 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                    {gallery.map((path, index) => {
                        // Only the photos added by the upload that just finished animate in.
                        const isNew = animateFrom !== null && index >= animateFrom

                        return (
                            <div
                                key={path}
                                className={cn(
                                    'group relative overflow-hidden rounded-lg border bg-muted',
                                    isNew && 'animate-fade-in-up motion-reduce:animate-none'
                                )}
                                style={
                                    isNew
                                        ? { animationDelay: `${(index - (animateFrom ?? 0)) * 60}ms` }
                                        : undefined
                                }
                            >
                                <img
                                    src={media(path) ?? undefined}
                                    alt={`Foto galeri ${index + 1}`}
                                    className="aspect-square w-full object-cover transition-transform duration-300 group-hover:scale-105"
                                />
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="icon"
                                    aria-label={`Hapus foto galeri ${index + 1}`}
                                    loading={removingPath === path}
                                    disabled={uploading}
                                    onClick={() => removePhoto(path)}
                                    className="absolute right-1 top-1 h-7 w-7 bg-card/90 text-destructive hover:bg-destructive/10"
                                >
                                    {removingPath !== path && <Trash2 className="h-3.5 w-3.5" />}
                                </Button>
                            </div>
                        )
                    })}
                </div>
            )}

            {pending.length > 0 && (
                <div>
                    <div className="mb-2 flex items-center justify-between gap-3">
                        <p className="text-xs font-medium text-muted-foreground">
                            Pratinjau sebelum diunggah
                        </p>
                        <span className="text-xs text-muted-foreground">
                            {formatBytes(pending.reduce((total, item) => total + item.file.size, 0))}
                        </span>
                    </div>
                    <div className="grid grid-cols-3 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                        {pending.map((item, index) => (
                            <div
                                key={item.url}
                                className="group relative animate-pop-in overflow-hidden rounded-lg border border-primary/30 bg-muted motion-reduce:animate-none"
                                style={{ animationDelay: `${index * 40}ms` }}
                            >
                                <img
                                    src={item.url}
                                    alt={`Pratinjau ${item.file.name}`}
                                    className={cn(
                                        'aspect-square w-full object-cover transition-opacity duration-200',
                                        uploading && 'opacity-40'
                                    )}
                                />
                                <span className="absolute inset-x-0 bottom-0 truncate bg-gradient-to-t from-black/70 to-transparent px-1.5 py-1 text-[10px] font-medium text-white">
                                    {formatBytes(item.file.size)}
                                </span>
                                {!uploading && (
                                    <button
                                        type="button"
                                        aria-label={`Batalkan ${item.file.name}`}
                                        onClick={() => removePending(item.url)}
                                        className="absolute right-1 top-1 grid h-6 w-6 place-items-center rounded-full border bg-card/90 text-destructive transition-colors hover:bg-destructive/10 focus-visible:ring-2 focus-visible:ring-ring"
                                    >
                                        <X className="h-3.5 w-3.5" />
                                    </button>
                                )}
                            </div>
                        ))}
                    </div>
                </div>
            )}

            <Dropzone
                id="gallery"
                accept="image/*"
                multiple
                disabled={uploading || isFull}
                error={clientError ?? undefined}
                onFiles={handleFiles}
                hint={
                    isFull
                        ? `Galeri penuh (${maxPhotos} foto). Hapus salah satu foto untuk menambah.`
                        : `JPG, PNG, atau WEBP · maksimal ${formatBytes(MAX_IMAGE_BYTES)} per foto · bisa pilih beberapa sekaligus.`
                }
            >
                <div className="flex flex-col items-center gap-2">
                    <span className="flex h-11 w-11 items-center justify-center rounded-full bg-primary/10 text-primary transition-transform duration-200 group-hover:-translate-y-0.5 group-data-[dragging=true]:animate-bounce motion-reduce:group-data-[dragging=true]:animate-none">
                        {pending.length > 0 ? <Plus className="h-5 w-5" /> : <ImagePlus className="h-5 w-5" />}
                    </span>
                    <span className="text-sm font-medium">
                        {isFull
                            ? 'Galeri penuh'
                            : pending.length > 0
                              ? 'Tambah foto lain'
                              : 'Tarik foto ke sini atau klik untuk memilih'}
                    </span>
                    <span className="text-xs text-muted-foreground">
                        {isFull
                            ? 'Semua slot sudah terpakai.'
                            : `${used}/${maxPhotos} slot terpakai`}
                    </span>
                </div>
            </Dropzone>

            {uploading && (
                <UploadProgress
                    percentage={percentage}
                    label={`Mengunggah ${pending.length} foto`}
                />
            )}

            {uploadedCount !== null && (
                <UploadSuccess>
                    {uploadedCount} foto berhasil ditambahkan ke galeri.
                </UploadSuccess>
            )}

            {serverError && <p className="text-xs text-destructive">{serverError}</p>}

            <div className="flex flex-wrap items-center gap-2">
                <Button type="submit" size="sm" loading={uploading} disabled={pending.length === 0}>
                    <Upload className="h-4 w-4" />
                    Upload Photos
                </Button>
                {pending.length > 0 && !uploading && (
                    <Button type="button" variant="ghost" size="sm" onClick={clearPending}>
                        Batal
                    </Button>
                )}
            </div>
        </form>
    )
}
