import * as React from 'react'
import { format, parseISO, isValid } from 'date-fns'
import { id as localeId } from 'date-fns/locale/id'
import { Calendar as CalendarIcon, ChevronDown } from 'lucide-react'
import { Calendar } from '@/components/ui/calendar'
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover'
import { Button } from '@/components/ui/button'
import { cn } from '@/lib/utils'

export interface DateTimePickerProps {
    id?: string
    value: string
    onChange: (value: string) => void
    error?: string
    disabled?: boolean
    placeholder?: string
    className?: string
}

const pad = (v: number) => String(v).padStart(2, '0')

/**
 * Custom datetime picker: calendar (react-day-picker) + hour/minute inputs,
 * in a Radix popover. Replaces the native `datetime-local` picker.
 *
 * The external contract is unchanged from the native input it replaces:
 * `value` / `onChange` use the `YYYY-MM-DDTHH:MM` string format that
 * `datetime-local` produced, so the Inertia form and the backend
 * (`PUT /invitation`) need no changes. The trigger label is formatted for
 * Indonesian (`d MMM yyyy, HH:mm`, locale `id`).
 */
export function DateTimePicker({
    id: pickerId,
    value,
    onChange,
    error,
    disabled = false,
    placeholder = 'Pilih tanggal & waktu',
    className,
}: DateTimePickerProps) {
    const [open, setOpen] = React.useState(false)

    const parsed = value ? parseISO(value) : undefined
    const selectedDate = parsed && isValid(parsed) ? parsed : undefined
    const hour = selectedDate ? pad(selectedDate.getHours()) : ''
    const minute = selectedDate ? pad(selectedDate.getMinutes()) : ''

    const emit = (date: Date) => {
        onChange(format(date, "yyyy-MM-dd'T'HH:mm"))
    }

    const handleSelectDay = (day: Date | undefined) => {
        if (!day) return
        // Keep the existing time (or default 08:00) when the day changes.
        const base = selectedDate ?? new Date(day)
        const next = new Date(day)
        next.setHours(base.getHours(), base.getMinutes(), 0, 0)
        emit(next)
    }

    const handleTimeChange = (part: 'hour' | 'minute', raw: string) => {
        if (raw !== '' && !/^\d{1,2}$/.test(raw)) return
        const base = selectedDate ? new Date(selectedDate) : new Date()
        if (part === 'hour') {
            const h = raw === '' ? 0 : Math.min(23, parseInt(raw, 10))
            base.setHours(h)
        } else {
            const m = raw === '' ? 0 : Math.min(59, parseInt(raw, 10))
            base.setMinutes(m)
        }
        base.setSeconds(0, 0)
        emit(base)
    }

    const timeInputClass =
        'h-9 w-14 rounded-md border border-input bg-card px-2 text-center text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50'

    return (
        <Popover open={open} onOpenChange={setOpen}>
            <PopoverTrigger asChild>
                <Button
                    id={pickerId}
                    type="button"
                    variant="outline"
                    disabled={disabled}
                    className={cn(
                        'w-full justify-between font-normal',
                        !selectedDate && 'text-muted-foreground',
                        error && 'border-destructive focus-visible:ring-destructive',
                        className
                    )}
                    aria-invalid={!!error}
                >
                    <span className="flex items-center gap-2 truncate">
                        <CalendarIcon className="h-4 w-4 shrink-0 text-muted-foreground" />
                        {selectedDate ? format(selectedDate, "d MMM yyyy, HH:mm", { locale: localeId }) : placeholder}
                    </span>
                    <ChevronDown className="h-4 w-4 shrink-0 text-muted-foreground" />
                </Button>
            </PopoverTrigger>
            <PopoverContent className="w-auto p-0" align="start">
                <div className="p-1">
                    <Calendar
                        mode="single"
                        selected={selectedDate}
                        onSelect={handleSelectDay}
                        defaultMonth={selectedDate}
                    />
                </div>
                <div className="flex items-center gap-2 border-t p-3">
                    <label htmlFor={pickerId ? `${pickerId}-hour` : undefined} className="text-xs text-muted-foreground">
                        Jam
                    </label>
                    <input
                        id={pickerId ? `${pickerId}-hour` : undefined}
                        inputMode="numeric"
                        placeholder="08"
                        value={hour}
                        disabled={disabled}
                        onChange={(e) => handleTimeChange('hour', e.target.value)}
                        className={timeInputClass}
                        aria-label="Jam"
                    />
                    <span className="text-sm text-muted-foreground">:</span>
                    <input
                        inputMode="numeric"
                        placeholder="00"
                        value={minute}
                        disabled={disabled}
                        onChange={(e) => handleTimeChange('minute', e.target.value)}
                        className={timeInputClass}
                        aria-label="Menit"
                    />
                    <div className="ml-auto flex gap-1">
                        <Button type="button" size="sm" onClick={() => setOpen(false)} disabled={disabled}>
                            OK
                        </Button>
                    </div>
                </div>
            </PopoverContent>
        </Popover>
    )
}
