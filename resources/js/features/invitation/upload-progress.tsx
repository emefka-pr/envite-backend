import { CheckCircle2, Loader2 } from 'lucide-react'
import type { ReactNode } from 'react'
import { cn } from '@/lib/utils'

interface UploadProgressProps {
    /** 0-100, or `null` while the browser cannot compute it yet. */
    percentage: number | null
    label?: string
    className?: string
}

/**
 * Animated upload feedback: label, percentage and a bar with a shimmer sweep.
 * The shimmer is what makes the bar feel alive even when the percentage stalls
 * on a slow connection.
 */
export function UploadProgress({ percentage, label = 'Mengunggah…', className }: UploadProgressProps) {
    const indeterminate = percentage === null

    return (
        <div
            className={cn('animate-fade-in space-y-1.5 motion-reduce:animate-none', className)}
            role="status"
            aria-live="polite"
        >
            <div className="flex items-center justify-between gap-3 text-xs">
                <span className="flex min-w-0 items-center gap-1.5 font-medium text-foreground">
                    <Loader2 className="h-3.5 w-3.5 shrink-0 animate-spin text-primary" />
                    <span className="truncate">{label}</span>
                </span>
                <span className="shrink-0 tabular-nums text-muted-foreground">
                    {indeterminate ? 'Menyiapkan…' : `${percentage}%`}
                </span>
            </div>
            <div
                className="relative h-2 overflow-hidden rounded-full bg-muted"
                role="progressbar"
                aria-valuemin={0}
                aria-valuemax={100}
                aria-valuenow={indeterminate ? undefined : percentage}
                aria-label={label}
            >
                <div
                    className={cn(
                        'relative h-full overflow-hidden rounded-full bg-primary transition-[width] duration-200 ease-out',
                        indeterminate && 'w-1/3 animate-pulse motion-reduce:animate-none'
                    )}
                    style={indeterminate ? undefined : { width: `${Math.max(percentage, 2)}%` }}
                >
                    <span className="absolute inset-0 -translate-x-full animate-shimmer bg-gradient-to-r from-transparent via-white/60 to-transparent motion-reduce:animate-none" />
                </div>
            </div>
        </div>
    )
}

/** Success feedback shown above the uploader after a completed upload. */
export function UploadSuccess({ children }: { children: ReactNode }) {
    return (
        <p
            role="status"
            className="flex animate-success-pop items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-medium text-emerald-800 motion-reduce:animate-none"
        >
            <CheckCircle2 className="h-4 w-4 shrink-0" />
            {children}
        </p>
    )
}
