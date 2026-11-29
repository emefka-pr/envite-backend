/**
 * Client-side mirror of the server upload rules.
 *
 * The server stays the source of truth (`UploadCoverRequest` / `UploadGalleryRequest`
 * and `InvitationService::MAX_GALLERY`); these values only exist so the customer gets
 * instant feedback instead of a failed round-trip.
 */
export const MAX_IMAGE_BYTES = 5 * 1024 * 1024
export const MAX_GALLERY_PHOTOS = 12

/** Human readable file size, e.g. `1.8 MB`. */
export function formatBytes(bytes: number): string {
    if (!Number.isFinite(bytes) || bytes <= 0) return '0 B'

    const units = ['B', 'KB', 'MB', 'GB']
    const exponent = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1)
    const value = bytes / 1024 ** exponent

    return `${value.toFixed(value >= 10 || exponent === 0 ? 0 : 1)} ${units[exponent]}`
}

/**
 * Returns an error message when `file` cannot be uploaded, or `null` when it can.
 */
export function validateImageFile(file: File): string | null {
    if (!file.type.startsWith('image/')) {
        return `"${file.name}" bukan file gambar.`
    }

    if (file.size > MAX_IMAGE_BYTES) {
        return `"${file.name}" berukuran ${formatBytes(file.size)}, maksimal ${formatBytes(MAX_IMAGE_BYTES)}.`
    }

    return null
}

/** Percent (0-100) from Inertia's progress event, or `null` while unknown. */
export function progressPercentage(progress: { percentage?: number; loaded: number; total?: number } | null): number | null {
    if (!progress) return null

    if (typeof progress.percentage === 'number') {
        return Math.min(100, Math.max(0, Math.round(progress.percentage)))
    }

    if (progress.total && progress.total > 0) {
        return Math.min(100, Math.max(0, Math.round((progress.loaded / progress.total) * 100)))
    }

    return null
}
