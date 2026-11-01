import {
  useEffect,
  useLayoutEffect,
  useMemo,
  useRef,
  useState,
  type CSSProperties,
} from 'react'
import { createPortal } from 'react-dom'
import { Check, ChevronDown } from 'lucide-react'
import { cn } from '@/lib/utils'

export interface ComboboxOption {
  value: string
  label: string
}

interface ComboboxProps {
  id?: string
  value: string
  onChange: (value: string) => void
  options: ComboboxOption[]
  placeholder?: string
  searchPlaceholder?: string
  emptyMessage?: string
  error?: string
  disabled?: boolean
  /** Show a search box inside the panel. Defaults to true. */
  searchable?: boolean
  className?: string
}

const PANEL_GAP = 8

/**
 * Select2-style combobox: a styled trigger that opens a portal-mounted panel
 * with optional search and full keyboard navigation. Use it for dropdowns that
 * need search or a consistent look; `Select` remains for the simplest cases.
 */
export function Combobox({
  id,
  value,
  onChange,
  options,
  placeholder = 'Select an option',
  searchPlaceholder = 'Search...',
  emptyMessage = 'No results found.',
  error,
  disabled = false,
  searchable = true,
  className,
}: ComboboxProps) {
  const [open, setOpen] = useState(false)
  const [query, setQuery] = useState('')
  const [highlighted, setHighlighted] = useState(0)
  const [position, setPosition] = useState<{ top: number; left: number; width: number } | null>(null)

  const triggerRef = useRef<HTMLButtonElement>(null)
  const panelRef = useRef<HTMLDivElement>(null)
  const searchRef = useRef<HTMLInputElement>(null)
  const listRef = useRef<HTMLDivElement>(null)

  const selected = useMemo(
    () => options.find((option) => option.value === value) ?? null,
    [options, value]
  )

  const filtered = useMemo(() => {
    if (!searchable || query.trim() === '') return options
    const needle = query.trim().toLowerCase()
    return options.filter((option) => option.label.toLowerCase().includes(needle))
  }, [options, query, searchable])

  const openPanel = () => {
    if (disabled) return
    const selectedIndex = options.findIndex((option) => option.value === value)
    setQuery('')
    setHighlighted(selectedIndex >= 0 ? selectedIndex : 0)
    setOpen(true)
  }

  const closePanel = () => setOpen(false)

  const selectOption = (option: ComboboxOption) => {
    onChange(option.value)
    closePanel()
  }

  const handleQueryChange = (nextQuery: string) => {
    setQuery(nextQuery)
    setHighlighted(0)
  }

  // Close on outside click / Escape.
  useEffect(() => {
    if (!open) return

    const handleMouseDown = (e: MouseEvent) => {
      const target = e.target as Node
      if (triggerRef.current?.contains(target)) return
      if (panelRef.current?.contains(target)) return
      closePanel()
    }

    const handleKeyDown = (e: KeyboardEvent) => {
      if (e.key === 'Escape') closePanel()
    }

    document.addEventListener('mousedown', handleMouseDown)
    document.addEventListener('keydown', handleKeyDown)
    return () => {
      document.removeEventListener('mousedown', handleMouseDown)
      document.removeEventListener('keydown', handleKeyDown)
    }
  }, [open])

  // Focus the search box when the panel opens.
  useEffect(() => {
    if (!open) return
    if (searchable) {
      searchRef.current?.focus()
    } else {
      panelRef.current?.focus()
    }
  }, [open, searchable])

  // Position the portal panel below the trigger (flip above when short on space).
  useLayoutEffect(() => {
    if (!open) return

    const update = () => {
      const trigger = triggerRef.current
      const panel = panelRef.current
      if (!trigger || !panel) return

      const rect = trigger.getBoundingClientRect()
      const panelHeight = panel.offsetHeight
      const gap = PANEL_GAP

      let top = rect.bottom + gap
      if (top + panelHeight > window.innerHeight - gap) {
        top = Math.max(gap, rect.top - gap - panelHeight)
      }

      const width = rect.width
      let left = rect.left
      left = Math.max(gap, Math.min(left, window.innerWidth - width - gap))

      setPosition({ top, left, width })
    }

    update()
    window.addEventListener('scroll', update, true)
    window.addEventListener('resize', update)
    return () => {
      window.removeEventListener('scroll', update, true)
      window.removeEventListener('resize', update)
    }
  }, [open])

  // Keep the highlighted option visible while navigating with the keyboard.
  useEffect(() => {
    if (!open) return
    const list = listRef.current
    if (!list) return
    const node = list.querySelector<HTMLElement>(`[data-index="${highlighted}"]`)
    node?.scrollIntoView({ block: 'nearest' })
  }, [open, highlighted])

  const handleTriggerKeyDown = (e: React.KeyboardEvent<HTMLButtonElement>) => {
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Enter' || e.key === ' ') {
      e.preventDefault()
      openPanel()
    }
  }

  const handlePanelKeyDown = (e: React.KeyboardEvent<HTMLElement>) => {
    if (e.key === 'Tab') {
      closePanel()
    } else if (e.key === 'ArrowDown') {
      e.preventDefault()
      setHighlighted((prev) => Math.min(prev + 1, filtered.length - 1))
    } else if (e.key === 'ArrowUp') {
      e.preventDefault()
      setHighlighted((prev) => Math.max(prev - 1, 0))
    } else if (e.key === 'Enter') {
      e.preventDefault()
      const option = filtered[highlighted]
      if (option) selectOption(option)
    }
  }

  const panelStyle: CSSProperties = position
    ? { top: position.top, left: position.left, width: position.width }
    : { top: 0, left: 0, width: 0, visibility: 'hidden' }

  return (
    <>
      <button
        ref={triggerRef}
        id={id}
        type="button"
        role="combobox"
        aria-expanded={open}
        aria-haspopup="listbox"
        disabled={disabled}
        onClick={() => (open ? closePanel() : openPanel())}
        onKeyDown={handleTriggerKeyDown}
        className={cn(
          'flex h-10 w-full items-center justify-between gap-2 rounded-md border border-input bg-card px-3 py-2 text-left text-sm',
          'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
          'disabled:cursor-not-allowed disabled:opacity-50',
          error && 'border-destructive focus-visible:ring-destructive',
          className
        )}
      >
        <span className={cn('truncate', !selected && 'text-muted-foreground')}>
          {selected ? selected.label : placeholder}
        </span>
        <ChevronDown className="h-4 w-4 shrink-0 text-muted-foreground" />
      </button>

      {open &&
        createPortal(
          <div
            ref={panelRef}
            tabIndex={-1}
            onKeyDown={handlePanelKeyDown}
            style={panelStyle}
            className="fixed z-[60] flex max-h-72 flex-col overflow-hidden rounded-xl border bg-card shadow-lg outline-none animate-in fade-in zoom-in-95"
          >
            {searchable && (
              <div className="border-b p-2">
                <input
                  ref={searchRef}
                  value={query}
                  onChange={(e) => handleQueryChange(e.target.value)}
                  placeholder={searchPlaceholder}
                  className="h-9 w-full rounded-md border border-input bg-card px-3 text-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                />
              </div>
            )}

            <div
              ref={listRef}
              role="listbox"
              tabIndex={-1}
              className="flex-1 overflow-y-auto p-1 outline-none"
            >
              {filtered.map((option, index) => {
                const isSelected = option.value === value
                const isHighlighted = index === highlighted
                return (
                  <button
                    key={option.value}
                    type="button"
                    role="option"
                    aria-selected={isSelected}
                    data-index={index}
                    onMouseEnter={() => setHighlighted(index)}
                    onClick={() => selectOption(option)}
                    className={cn(
                      'flex w-full items-center justify-between gap-2 rounded-lg px-3 py-2 text-left text-sm font-medium transition-colors',
                      isHighlighted ? 'bg-muted text-foreground' : 'text-foreground'
                    )}
                  >
                    <span className="truncate">{option.label}</span>
                    {isSelected && <Check className="h-4 w-4 shrink-0 text-primary" />}
                  </button>
                )
              })}

              {filtered.length === 0 && (
                <p className="px-3 py-6 text-center text-sm text-muted-foreground">{emptyMessage}</p>
              )}
            </div>
          </div>,
          document.body
        )}
    </>
  )
}
