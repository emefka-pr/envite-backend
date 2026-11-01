import { forwardRef } from 'react'
import { Input, type InputProps } from '@/components/ui/input'
import { cn } from '@/lib/utils'

type DateTimeInputProps = Omit<InputProps, 'type'>

/**
 * Native `datetime-local` input with the shared `Input` styling.
 *
 * Wrapping it here (instead of writing `type="datetime-local"` on `Input` in
 * every form) gives one place to fix native quirks — currently the calendar
 * icon, which is invisible in dark mode unless `color-scheme` is set.
 */
const DateTimeInput = forwardRef<HTMLInputElement, DateTimeInputProps>(
  ({ className, ...props }, ref) => (
    <Input
      ref={ref}
      type="datetime-local"
      className={cn('appearance-none [color-scheme:light] dark:[color-scheme:dark]', className)}
      {...props}
    />
  )
)
DateTimeInput.displayName = 'DateTimeInput'

export { DateTimeInput }
export type { DateTimeInputProps }
