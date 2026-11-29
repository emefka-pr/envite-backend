import { useEffect, useRef, useState, type FormEvent } from 'react'
import { router, useForm } from '@inertiajs/react'
import { ImagePlus, Loader2, Trash2, Upload } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { Dropzone } from '@/components/ui/dropzone'
import {
    formatBytes,
    MAX_IMAGE_BYTES,
    progressPercentage,
    validateImageFile,
} from './media-limits'
import { UploadProgress, UploadSuccess } from './upload-progress'

interface CoverImageUploaderProps {
    /** Absolute URL of the stored cover, or `null` when the invitation has none. */
    coverUrl: string | null
}

/**
 * Cover picker with an instant local preview, upload progress and a success
 * flash.
 *
 * The preview is an object URL created from the picked `File`, so the customer
 * sees the actual photo before any request leaves the browser. It is revoked
 * when the selection changes, after a successful upload and on unmount.
 */
export function CoverImageUploader({ coverUrl }: CoverImageUploaderProps) {
    const form = useForm<{ cover: File | null }>({ cover: null })
    const [selected, setSelected] = useState<File | null>(null)
    const [previewUrl, setPreviewUrl] = useState<string | null>(null)
    const [clientError, setClientError] = useState<string | null>(null)
    const [uploaded, setUploaded] = useState(false)
    const [removing, setRemoving] = useState(false)
    const previewRef = useRef<string | null>(null)

    const uploading = form.processing
    const percentage = progressPercentage(form.progress)

    // Single revocation point for the object URL.
    useEffect(
        () => () => {
            if (previewRef.current) URL.revokeObjectURL(previewRef.current)
        },
        []
    )

    useEffect(() => {
        if (!uploaded) return
        const timer = window.setTimeout(() => setUploaded(false), 5000)
        return () => window.clearTimeout(timer)
    }, [uploaded])

    const replacePreview = (file: File | null) => {
        if (previewRef.current) URL.revokeObjectURL(previewRef.current)
        previewRef.current = file ? URL.createObjectURL(file) : null
        setPreviewUrl(previewRef.current)
        setSelected(file)
    }

    const handleFiles = (files: File[]) => {
        const file = files[0]
        if (!file) return

        const message = validateImageFile(file)
        if (message) {
            setClientError(message)
            return
        }

        setClientError(null)
        setUploaded(false)
        replacePreview(file)
        form.setData('cover', file)
        form.clearErrors('cover')
    }

    const clearSelection = () => {
        if (uploading) return
        replacePreview(null)
        form.setData('cover', null)
    }

    const submit = (event: FormEvent) => {
        event.preventDefault()
        if (!selected) return

        form.post('/invitation/cover', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                replacePreview(null)
                form.setData('cover', null)
                form.clearErrors()
                setClientError(null)
                setUploaded(true)
            },
        })
    }

    const removeCover = () => {
        if (!window.confirm('Hapus foto cover?')) return

        router.delete('/invitation/cover', {
            preserveScroll: true,
            onStart: () => setRemoving(true),
            onFinish: () => setRemoving(false),
        })
    }

    return (
        <form onSubmit={submit} className="space-y-4">
            {(previewUrl ?? coverUrl) && (
                <figure className="animate-fade-in-up motion-reduce:animate-none">
                    <div className="relative overflow-hidden rounded-xl border bg-muted">
                        <img
                            src={(previewUrl ?? coverUrl) ?? undefined}
                            alt={previewUrl ? 'Pratinjau cover baru' : 'Cover undangan'}
                            className="h-44 w-full object-cover"
                        />
                        <div className="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/55 via-transparent to-transparent" />
                        <span className="absolute bottom-2 left-3 text-xs font-medium text-white">
                            {previewUrl ? 'Pratinjau baru · belum diunggah' : 'Cover aktif'}
                        </span>
                        {!selected && !uploading && (
                            <Button
                                type="button"
                                variant="outline"
                                size="icon"
                                aria-label="Hapus foto cover"
                                loading={removing}
                                onClick={removeCover}
                                className="absolute right-2 top-2 h-8 w-8 bg-card/90 text-destructive hover:bg-destructive/10"
                            >
                                {!removing && <Trash2 className="h-4 w-4" />}
                            </Button>
                        )}
                        {uploading && (
                            <div className="absolute inset-0 grid animate-fade-in place-items-center bg-black/45 backdrop-blur-[1px] motion-reduce:animate-none">
                                <div className="text-center text-white">
                                    <Loader2 className="mx-auto h-6 w-6 animate-spin" />
                                    <p className="mt-1 text-sm font-semibold tabular-nums">
                                        {percentage === null ? 'Mengunggah…' : `${percentage}%`}
                                    </p>
                                </div>
                            </div>
                        )}
                    </div>
                </figure>
            )}

            <Dropzone
                id="cover"
                accept="image/*"
                disabled={uploading}
                error={clientError ?? undefined}
                onFiles={handleFiles}
                hint={`JPG, PNG, atau WEBP · maksimal ${formatBytes(MAX_IMAGE_BYTES)}.`}
            >
                <div className="flex flex-col items-center gap-1.5">
                    <span className="flex h-11 w-11 items-center justify-center rounded-full bg-primary/10 text-primary transition-transform duration-200 group-hover:-translate-y-0.5 group-data-[dragging=true]:animate-bounce motion-reduce:group-data-[dragging=true]:animate-none">
                        <ImagePlus className="h-5 w-5" />
                    </span>
                    <span className="text-sm font-medium">
                        {selected
                            ? 'Klik untuk memilih file lain'
                            : coverUrl
                              ? 'Klik atau tarik untuk mengganti cover'
                              : 'Tarik gambar ke sini atau klik untuk memilih'}
                    </span>
                    <span className="max-w-full truncate text-xs text-muted-foreground">
                        {selected
                            ? `${selected.name} · ${formatBytes(selected.size)}`
                            : coverUrl
                              ? 'File baru akan menggantikan cover aktif.'
                              : 'Belum ada cover.'}
                    </span>
                </div>
            </Dropzone>

            {uploading && (
                <UploadProgress
                    percentage={percentage}
                    label={selected ? `Mengunggah ${selected.name}` : 'Mengunggah cover'}
                />
            )}

            {uploaded && <UploadSuccess>Cover berhasil diperbarui.</UploadSuccess>}

            {form.errors.cover && <p className="text-xs text-destructive">{form.errors.cover}</p>}

            <div className="flex flex-wrap items-center gap-2">
                <Button type="submit" size="sm" loading={uploading} disabled={!selected}>
                    <Upload className="h-4 w-4" />
                    Upload Cover
                </Button>
                {selected && !uploading && (
                    <Button type="button" variant="ghost" size="sm" onClick={clearSelection}>
                        Batal
                    </Button>
                )}
            </div>
        </form>
    )
}
