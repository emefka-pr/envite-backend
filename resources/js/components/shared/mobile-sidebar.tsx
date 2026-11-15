import { useEffect, useRef } from 'react'
import { Link, usePage } from '@inertiajs/react'
import { X } from 'lucide-react'
import { cn } from '@/lib/utils'
import { getNavItems, isNavItemActive } from '@/lib/navigation'
import type { InertiaSharedProps } from '@/types'

interface MobileSidebarProps {
    open: boolean
    onClose: () => void
    currentPath?: string
}

export function MobileSidebar({ open, onClose, currentPath = '/dashboard' }: MobileSidebarProps) {
    const panelRef = useRef<HTMLDivElement>(null)
    const { auth } = usePage<InertiaSharedProps>().props
    const user = auth.user
    const navItems = getNavItems(user?.role)

    useEffect(() => {
        if (!open) return
        panelRef.current?.focus()
        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') onClose()
        }
        document.addEventListener('keydown', handleKeyDown)
        return () => document.removeEventListener('keydown', handleKeyDown)
    }, [open, onClose])

    return (
        <>
            {open && (
                <div
                    className="fixed inset-0 z-40 bg-black/50"
                    onClick={onClose}
                    role="presentation"
                />
            )}

            <div
                ref={panelRef}
                tabIndex={-1}
                role="dialog"
                aria-modal="true"
                aria-label="Main navigation"
                aria-hidden={!open}
                inert={!open}
                className={cn(
                    'fixed top-4 left-4 bottom-4 z-50 w-72 bg-card border rounded-2xl shadow-lg overflow-hidden transform transition-transform duration-200 ease-in-out focus:outline-none md:hidden',
                    open ? 'translate-x-0' : '-translate-x-[calc(100%+1rem)]'
                )}
            >
                <div className="flex items-center justify-between px-6 h-16 border-b">
                    <div className="flex items-center gap-3">
                        <div className="h-9 w-9 rounded-lg bg-primary flex items-center justify-center text-sm font-bold text-primary-foreground">
                            W
                        </div>
                        <span className="font-semibold text-lg">WeddingInv</span>
                    </div>
                    <button
                        onClick={onClose}
                        className="h-9 w-9 flex items-center justify-center rounded-md hover:bg-muted"
                        aria-label="Close menu"
                    >
                        <X className="h-4 w-4" />
                    </button>
                </div>

                <nav className="px-3 py-4 space-y-1">
                    {navItems.map((item) => {
                        const Icon = item.icon
                        const isActive = isNavItemActive(item, currentPath)
                        return (
                            <Link
                                key={item.title}
                                href={item.href}
                                onClick={onClose}
                                aria-current={isActive ? 'page' : undefined}
                                className={cn(
                                    'flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors',
                                    isActive
                                        ? 'bg-primary text-primary-foreground'
                                        : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                                )}
                            >
                                <Icon className="h-4 w-4" />
                                {item.title}
                            </Link>
                        )
                    })}
                </nav>

                <div className="absolute bottom-0 left-0 right-0 px-3 py-4 border-t">
                    <div className="flex items-center gap-3 px-3 py-2.5 rounded-lg">
                        <div className="h-8 w-8 rounded-full bg-muted flex items-center justify-center text-sm font-medium">
                            {user?.name.charAt(0).toUpperCase() ?? 'C'}
                        </div>
                        <div className="flex-1 min-w-0">
                            <p className="text-sm font-medium truncate">{user?.name ?? 'Customer'}</p>
                            <p className="text-xs text-muted-foreground truncate">{user?.email ?? ''}</p>
                        </div>
                    </div>
                </div>
            </div>
        </>
    )
}
