import {
    useRef,
    useState,
    type DragEvent,
    type KeyboardEvent,
    type MouseEvent,
    type ReactNode,
} from 'react'
import { cn } from '@/lib/utils'

interface DropzoneProps {
    /** Id forwarded to the underlying (hidden) file input. */
    id?: string
    accept?: string
    multiple?: boolean
    disabled?: boolean
    /** Shows the error styling and is read by assistive tech. */
    error?: string
    className?: string
    /** Small text under the zone, e.g. accepted formats and size limit. */
    hint?: ReactNode
    children: ReactNode
    onFiles: (files: File[]) => void
}

/**
 * Click-or-drop file picker used by the invitation media uploaders.
 *
 * Keeps the hidden input (so native file picking and `accept` filtering still
 * work) and layers drag/drop, keyboard and error handling on top. Rendering of
 * the zone body is left to the caller so the same primitive serves both the
 * single-file cover picker and the multi-file gallery picker.
 */
export function Dropzone({
    id,
    accept,
    multiple = false,
    disabled = false,
    error,
    className,
    hint,
    children,
    onFiles,
}: DropzoneProps) {
    const inputRef = useRef<HTMLInputElement>(null)
    // dragenter/dragleave fire for every child element, so track depth instead
    // of toggling the state on each event.
    const dragDepth = useRef(0)
    const [dragging, setDragging] = useState(false)

    const openPicker = () => {
        if (!disabled) inputRef.current?.click()
    }

    // The hidden input lives inside the clickable zone, so a programmatic
    // `input.click()` bubbles back here. Ignore those events to avoid
    // re-entering the picker.
    const handleZoneClick = (event: MouseEvent<HTMLDivElement>) => {
        if (event.target === inputRef.current) return
        openPicker()
    }

    const handleKeyDown = (event: KeyboardEvent<HTMLDivElement>) => {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault()
            openPicker()
        }
    }

    const handleDragEnter = (event: DragEvent<HTMLDivElement>) => {
        event.preventDefault()
        if (disabled) return
        dragDepth.current += 1
        setDragging(true)
    }

    const handleDragOver = (event: DragEvent<HTMLDivElement>) => {
        event.preventDefault()
        if (!disabled) event.dataTransfer.dropEffect = 'copy'
    }

    const handleDragLeave = (event: DragEvent<HTMLDivElement>) => {
        event.preventDefault()
        dragDepth.current = Math.max(0, dragDepth.current - 1)
        if (dragDepth.current === 0) setDragging(false)
    }

    const handleDrop = (event: DragEvent<HTMLDivElement>) => {
        event.preventDefault()
        dragDepth.current = 0
        setDragging(false)
        if (disabled) return

        const files = Array.from(event.dataTransfer.files)
        if (files.length > 0) onFiles(multiple ? files : files.slice(0, 1))
    }

    return (
        <div className="space-y-2">
            <div
                role="button"
                tabIndex={disabled ? -1 : 0}
                aria-disabled={disabled}
                aria-invalid={error ? true : undefined}
                aria-describedby={error ? `${id ?? 'dropzone'}-error` : undefined}
                onClick={handleZoneClick}
                onKeyDown={handleKeyDown}
                onDragEnter={handleDragEnter}
                onDragOver={handleDragOver}
                onDragLeave={handleDragLeave}
                onDrop={handleDrop}
                data-dragging={dragging ? 'true' : undefined}
                className={cn(
                    'group relative w-full cursor-pointer rounded-xl border-2 border-dashed border-input bg-muted/30 px-5 py-5 text-center transition-all duration-200',
                    'hover:border-ring/60 hover:bg-muted/50 focus-visible:ring-2 focus-visible:ring-ring',
                    'data-[dragging=true]:scale-[1.01] data-[dragging=true]:border-ring data-[dragging=true]:bg-accent/10',
                    'data-[dragging=true]:shadow-lg data-[dragging=true]:ring-4 data-[dragging=true]:ring-ring/15',
                    disabled && 'cursor-not-allowed opacity-60 hover:border-input hover:bg-muted/30',
                    error &&
                        'animate-shake border-destructive/60 bg-destructive/5 motion-reduce:animate-none data-[dragging=true]:ring-destructive/15',
                    className
                )}
            >
                <input
                    ref={inputRef}
                    id={id}
                    type="file"
                    accept={accept}
                    multiple={multiple}
                    disabled={disabled}
                    tabIndex={-1}
                    className="sr-only"
                    onChange={(event) => {
                        const files = Array.from(event.target.files ?? [])
                        if (files.length > 0) onFiles(multiple ? files : files.slice(0, 1))
                        // Reset so picking the same file again still fires `onChange`.
                        event.target.value = ''
                    }}
                />
                {children}
            </div>
            {hint && <p className="text-xs text-muted-foreground">{hint}</p>}
            {error && (
                <p id={`${id ?? 'dropzone'}-error`} className="text-xs text-destructive">
                    {error}
                </p>
            )}
        </div>
    )
}
