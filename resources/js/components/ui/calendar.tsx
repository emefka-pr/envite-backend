import * as React from 'react'
import { DayPicker, UI, type DayPickerProps, type ClassNames } from 'react-day-picker'
import { id as localeId } from 'react-day-picker/locale/id'
import { cn } from '@/lib/utils'

// react-day-picker v10 ships its own default stylesheet. We import it so the
// unstyled layout (grid, nav, buttons) works, then override its CSS variables
// and per-element classNames below to match our design tokens (light + dark).
import 'react-day-picker/style.css'

export type CalendarProps = DayPickerProps

const defaultClassNames: ClassNames = {
    [UI.Root]: 'rdp-root p-1',
    [UI.Months]: 'relative flex flex-col sm:flex-row space-y-4 sm:space-x-4 sm:space-y-0',
    [UI.Month]: 'relative space-y-4',
    [UI.MonthCaption]: 'flex items-center gap-1 px-10 pt-1 pb-1',
    [UI.CaptionLabel]: 'text-sm font-medium flex-1 text-center',
    [UI.Nav]: 'space-x-1 flex items-center',
    [UI.PreviousMonthButton]: 'absolute left-1 top-1 z-10 inline-flex h-7 w-7 items-center justify-center rounded-md text-sm font-medium opacity-50 transition-colors hover:bg-muted hover:opacity-100 focus:outline-none focus:ring-2 focus:ring-ring disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg]:size-4',
    [UI.NextMonthButton]: 'absolute right-1 top-1 z-10 inline-flex h-7 w-7 items-center justify-center rounded-md text-sm font-medium opacity-50 transition-colors hover:bg-muted hover:opacity-100 focus:outline-none focus:ring-2 focus:ring-ring disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg]:size-4',
    [UI.MonthGrid]: 'w-full border-collapse space-y-1',
    [UI.Weekdays]: 'flex',
    [UI.Weekday]: 'text-muted-foreground w-8 font-normal text-[0.8rem] text-center',
    [UI.Weeks]: '',
    [UI.Week]: 'flex w-full mt-2',
    [UI.Day]: 'h-8 w-8 p-0 font-normal inline-flex items-center justify-center text-sm rounded-md hover:bg-muted hover:text-foreground aria-selected:opacity-100 aria-selected:bg-primary aria-selected:text-primary-foreground aria-selected:hover:bg-primary aria-selected:hover:text-primary-foreground aria-selected:focus:bg-primary aria-selected:focus:text-primary-foreground',
    [UI.DayButton]: 'h-full w-full p-0 font-normal inline-flex items-center justify-center rounded-md',
    [UI.Chevron]: 'h-4 w-4',
    [UI.Dropdowns]: '',
    [UI.Dropdown]: '',
    [UI.DropdownRoot]: '',
    [UI.MonthsDropdown]: '',
    [UI.YearsDropdown]: '',
    [UI.Footer]: 'text-sm text-muted-foreground',
    [UI.WeekNumber]: '',
    [UI.WeekNumberHeader]: '',
    // DayFlag / SelectionState keys extend UI.Day — merge via modifiers.*
    // These object keys are the literal flag values.
    today: 'bg-accent text-accent-foreground',
    outside: 'text-muted-foreground opacity-50',
    disabled: 'text-muted-foreground opacity-50',
    hidden: 'invisible',
    focused: '',
    selected: 'bg-primary text-primary-foreground hover:bg-primary hover:text-primary-foreground focus:bg-primary focus:text-primary-foreground',
    range_middle: 'aria-selected:bg-accent aria-selected:text-accent-foreground',
    range_start: '',
    range_end: '',
    weeks_before_enter: '',
    weeks_before_exit: '',
    weeks_after_enter: '',
    weeks_after_exit: '',
    caption_after_enter: '',
    caption_after_exit: '',
    caption_before_enter: '',
    caption_before_exit: '',
}

/**
 * shadcn-style Calendar wrapper around react-day-picker v10.
 *
 * The library styles itself through CSS variables on `.rdp-root` and
 * `classNames` per element (keyed by the `UI` enum in v10), so all theming
 * lives here — one place to fix — instead of in every consumer. Colors map to
 * the shared `--color-*` tokens in `resources/css/app.css`, which already have
 * `.dark` variants. Locale is Indonesian (`id`) by default.
 */
function Calendar({
    className,
    classNames,
    showOutsideDays = true,
    locale = localeId,
    ...props
}: DayPickerProps & { className?: string }) {
    return (
        <DayPicker
            navLayout="around"
            showOutsideDays={showOutsideDays}
            locale={locale}
            className={cn('p-1', className)}
            classNames={{ ...defaultClassNames, ...classNames }}
            style={
                {
                    // Map the library's accent variables to our theme tokens.
                    '--rdp-accent-color': 'var(--color-primary)',
                    '--rdp-accent-background-color': 'var(--color-accent)',
                    '--rdp-day_button-border-radius': '0.375rem',
                    '--rdp-selected-border': 'none',
                    '--rdp-today-color': 'var(--color-accent-foreground)',
                } as React.CSSProperties
            }
            {...props}
        />
    )
}
Calendar.displayName = 'Calendar'

export { Calendar }
