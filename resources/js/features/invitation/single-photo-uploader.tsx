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

interface SinglePhotoUploaderProps {
    /** Absolute URL of the stored photo, or `null` when none. */
    photoUrl: string | null
    /** Endpoint that accepts the file (`/invitation/groom-photo` etc.). */
    uploadUrl: string
    /** Endpoint that deletes the stored photo. */
    deleteUrl: string
    /** Form field name expected by the server (`groom_photo` / `bride_photo` / `qris`). */
    fieldName: 'groom_photo' | 'bride_photo' | 'qris'
    /** Human label used in copy + aria text. */
    label: string
    /** Eyebrow shown over the preview, e.g. "Foto aktif". */
    activeLabel?: string
}

/**
 * Single-image picker (groom / bride photo) with an instant local preview,
 * upload progress and a success flash. Mirrors CoverImageUploader so the two
 * Media cards behave identically; the field/upload/delete endpoints are
 * injected so the same component serves both photos.
 */
export function SinglePhotoUploader({
    photoUrl,
    uploadUrl,
    deleteUrl,
    fieldName,
    label,
    activeLabel = 'Foto aktif',
}: SinglePhotoUploaderProps) {
    const form = useForm<Record<string, File | null>>({ [fieldName]: null })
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
        form.setData(fieldName, file)
        form.clearErrors(fieldName)
    }

    const clearSelection = () => {
        if (uploading) return
        replacePreview(null)
        form.setData(fieldName, null)
    }

    const submit = (event: FormEvent) => {
        event.preventDefault()
        if (!selected) return

        form.post(uploadUrl, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                replacePreview(null)
                form.setData(fieldName, null)
                form.clearErrors()
                setClientError(null)
                setUploaded(true)
            },
        })
    }

    const removePhoto = () => {
        if (!window.confirm(`Hapus ${label.toLowerCase()}?`)) return

        router.delete(deleteUrl, {
            preserveScroll: true,
            onStart: () => setRemoving(true),
            onFinish: () => setRemoving(false),
        })
    }

    const error = form.errors[fieldName]

    return (
        <form onSubmit={submit} className="space-y-4">
            {(previewUrl ?? photoUrl) && (
                <figure className="animate-fade-in-up motion-reduce:animate-none">
                    <div className="relative mx-auto aspect-square w-36 overflow-hidden rounded-full border bg-muted sm:w-40">
                        <img
                            src={(previewUrl ?? photoUrl) ?? undefined}
                            alt={previewUrl ? `Pratinjau ${label.toLowerCase()} baru` : label}
                            className="h-full w-full object-cover object-top"
                        />
                        <div className="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/55 via-transparent to-transparent" />
                        <span className="absolute bottom-2 left-1/2 -translate-x-1/2 whitespace-nowrap text-xs font-medium text-white">
                            {previewUrl ? 'Pratinjau baru · belum diunggah' : activeLabel}
                        </span>
                        {!selected && !uploading && (
                            <Button
                                type="button"
                                variant="outline"
                                size="icon"
                                aria-label={`Hapus ${label.toLowerCase()}`}
                                loading={removing}
                                onClick={removePhoto}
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
                id={fieldName}
                accept="image/*"
                disabled={uploading}
                error={clientError ?? error ?? undefined}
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
                            : photoUrl
                              ? `Klik atau tarik untuk mengganti ${label.toLowerCase()}`
                              : `Tarik gambar ke sini atau klik untuk memilih ${label.toLowerCase()}`}
                    </span>
                    <span className="max-w-full truncate text-xs text-muted-foreground">
                        {selected
                            ? `${selected.name} · ${formatBytes(selected.size)}`
                            : photoUrl
                              ? `File baru akan menggantikan ${label.toLowerCase()} aktif.`
                              : `Belum ada ${label.toLowerCase()}.`}
                    </span>
                </div>
            </Dropzone>

            {uploading && (
                <UploadProgress
                    percentage={percentage}
                    label={selected ? `Mengunggah ${selected.name}` : `Mengunggah ${label.toLowerCase()}`}
                />
            )}

            {uploaded && <UploadSuccess>{label} berhasil diperbarui.</UploadSuccess>}

            {error && <p className="text-xs text-destructive">{error}</p>}

            <div className="flex flex-wrap items-center gap-2">
                <Button type="submit" size="sm" loading={uploading} disabled={!selected}>
                    <Upload className="h-4 w-4" />
                    Upload {label}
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
