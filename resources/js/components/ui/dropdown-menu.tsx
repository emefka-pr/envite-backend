import {
  createContext,
  useContext,
  useState,
  useRef,
  useEffect,
  useLayoutEffect,
  forwardRef,
  type CSSProperties,
  type HTMLAttributes,
  type ButtonHTMLAttributes,
  type MutableRefObject,
  type ReactNode,
} from 'react'
import { createPortal } from 'react-dom'
import { cn } from '@/lib/utils'

interface DropdownMenuContextType {
  open: boolean
  setOpen: (open: boolean) => void
  triggerRef: MutableRefObject<HTMLButtonElement | null>
}

const DropdownMenuContext = createContext<DropdownMenuContextType | null>(null)

function useDropdownMenu() {
  const ctx = useContext(DropdownMenuContext)
  if (!ctx) throw new Error('DropdownMenu components must be used within DropdownMenu')
  return ctx
}

interface DropdownMenuProps {
  children: ReactNode
}

function DropdownMenu({ children }: DropdownMenuProps) {
  const [open, setOpen] = useState(false)
  const triggerRef = useRef<HTMLButtonElement | null>(null)
  return (
    <DropdownMenuContext.Provider value={{ open, setOpen, triggerRef }}>
      {children}
    </DropdownMenuContext.Provider>
  )
}

interface DropdownMenuTriggerProps extends ButtonHTMLAttributes<HTMLButtonElement> {
  asChild?: boolean
}

const DropdownMenuTrigger = forwardRef<HTMLButtonElement, DropdownMenuTriggerProps>(
  ({ className, children, ...props }, ref) => {
    const { setOpen, triggerRef } = useDropdownMenu()
    return (
      <button
        ref={(node) => {
          triggerRef.current = node
          if (typeof ref === 'function') ref(node)
          else if (ref) ref.current = node
        }}
        type="button"
        onClick={(e) => {
          e.stopPropagation()
          setOpen(true)
        }}
        className={className}
        {...props}
      >
        {children}
      </button>
    )
  }
)
DropdownMenuTrigger.displayName = 'DropdownMenuTrigger'

interface DropdownMenuContentProps extends HTMLAttributes<HTMLDivElement> {
  align?: 'start' | 'end'
  /** Render the menu in a portal on document.body with fixed positioning (escapes overflow containers). */
  portal?: boolean
}

const DropdownMenuContent = forwardRef<HTMLDivElement, DropdownMenuContentProps>(
  ({ className, align = 'end', portal = false, children, style, ...props }, ref) => {
    const { open, setOpen, triggerRef } = useDropdownMenu()
    const contentRef = useRef<HTMLDivElement>(null)
    const [position, setPosition] = useState<{ top: number; left: number } | null>(null)

    useEffect(() => {
      if (!open) return

      const handleClickOutside = (e: MouseEvent) => {
        if (triggerRef.current && triggerRef.current.contains(e.target as Node)) return
        if (contentRef.current && !contentRef.current.contains(e.target as Node)) {
          setOpen(false)
        }
      }

      const handleEscape = (e: KeyboardEvent) => {
        if (e.key === 'Escape') setOpen(false)
      }

      document.addEventListener('mousedown', handleClickOutside)
      document.addEventListener('keydown', handleEscape)
      return () => {
        document.removeEventListener('mousedown', handleClickOutside)
        document.removeEventListener('keydown', handleEscape)
      }
    }, [open, setOpen, triggerRef])

    useLayoutEffect(() => {
      if (!open || !portal) return

      const update = () => {
        const trigger = triggerRef.current
        const content = contentRef.current
        if (!trigger || !content) return

        const rect = trigger.getBoundingClientRect()
        const menuWidth = content.offsetWidth
        const menuHeight = content.offsetHeight
        const gap = 8

        let top = rect.bottom + gap
        if (top + menuHeight > window.innerHeight - gap) {
          top = Math.max(gap, rect.top - gap - menuHeight)
        }

        let left = align === 'end' ? rect.right - menuWidth : rect.left
        left = Math.max(gap, Math.min(left, window.innerWidth - menuWidth - gap))

        setPosition({ top, left })
      }

      update()
      window.addEventListener('scroll', update, true)
      window.addEventListener('resize', update)
      return () => {
        window.removeEventListener('scroll', update, true)
        window.removeEventListener('resize', update)
      }
    }, [open, portal, align, triggerRef])

    if (!open) return null

    const portalStyle: CSSProperties | undefined = portal
      ? {
          top: position?.top ?? 0,
          left: position?.left ?? 0,
          visibility: position ? 'visible' : 'hidden',
        }
      : undefined

    const content = (
      <div
        ref={(node) => {
          contentRef.current = node
          if (typeof ref === 'function') ref(node)
          else if (ref) ref.current = node
        }}
        style={{ ...portalStyle, ...style }}
        className={cn(
          'z-50 min-w-[14rem] rounded-xl border bg-card p-1 shadow-lg animate-in fade-in zoom-in-95',
          portal ? 'fixed' : 'absolute top-full right-0 mt-2',
          !portal && align === 'start' && 'left-0 right-auto',
          className
        )}
        {...props}
      >
        {children}
      </div>
    )

    if (portal) return createPortal(content, document.body)
    return content
  }
)
DropdownMenuContent.displayName = 'DropdownMenuContent'

interface DropdownMenuItemProps extends ButtonHTMLAttributes<HTMLButtonElement> {
  inset?: boolean
}

const DropdownMenuItem = forwardRef<HTMLButtonElement, DropdownMenuItemProps>(
  ({ className, inset, children, ...props }, ref) => {
    const { setOpen } = useDropdownMenu()
    return (
      <button
        ref={ref}
        type="button"
        onClick={(e) => {
          props.onClick?.(e)
          setOpen(false)
        }}
        className={cn(
          'flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-foreground hover:bg-muted transition-colors cursor-pointer',
          inset && 'pl-8',
          className
        )}
        {...props}
      >
        {children}
      </button>
    )
  }
)
DropdownMenuItem.displayName = 'DropdownMenuItem'

const DropdownMenuSeparator = forwardRef<HTMLDivElement, HTMLAttributes<HTMLDivElement>>(
  ({ className, ...props }, ref) => (
    <div ref={ref} className={cn('my-1 h-px bg-border', className)} {...props} />
  )
)
DropdownMenuSeparator.displayName = 'DropdownMenuSeparator'

export { DropdownMenu, DropdownMenuTrigger, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator }
