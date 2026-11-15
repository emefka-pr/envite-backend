import { Link, usePage } from '@inertiajs/react'
import { cn } from '@/lib/utils'
import { getNavItems, isNavItemActive } from '@/lib/navigation'
import type { InertiaSharedProps } from '@/types'

interface SidebarProps {
    currentPath?: string
    collapsed?: boolean
}

export function Sidebar({ currentPath = '/dashboard', collapsed = false }: SidebarProps) {
    const { auth } = usePage<InertiaSharedProps>().props
    const user = auth.user
    const navItems = getNavItems(user?.role)

    return (
        <aside
            className={cn(
                'hidden md:flex md:flex-col md:shrink-0 sticky top-4 h-[calc(100vh-2rem)] bg-card border rounded-2xl overflow-hidden z-30 transition-[width] duration-200',
                collapsed ? 'md:w-20' : 'md:w-64 lg:w-72'
            )}
        >
            <div
                className={cn(
                    'flex items-center gap-3 h-16 border-b',
                    collapsed ? 'justify-center px-0' : 'px-6'
                )}
            >
                <div className="h-9 w-9 shrink-0 rounded-lg bg-primary flex items-center justify-center text-sm font-bold text-primary-foreground">
                    W
                </div>
                {!collapsed && <span className="font-semibold text-lg">WeddingInv</span>}
            </div>

            <nav className="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
                {navItems.map((item) => {
                    const Icon = item.icon
                    const isActive = isNavItemActive(item, currentPath)
                    return (
                        <Link
                            key={item.title}
                            href={item.href}
                            aria-current={isActive ? 'page' : undefined}
                            aria-label={item.title}
                            title={collapsed ? item.title : undefined}
                            className={cn(
                                'flex items-center gap-3 rounded-lg text-sm font-medium transition-colors',
                                collapsed ? 'justify-center px-0 py-2.5' : 'px-3 py-2.5',
                                isActive
                                    ? 'bg-primary text-primary-foreground'
                                    : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                            )}
                        >
                            <Icon className="h-4 w-4 shrink-0" />
                            {!collapsed && item.title}
                        </Link>
                    )
                })}
            </nav>

            <div className="px-3 py-4 border-t">
                <div
                    className={cn(
                        'flex items-center gap-3 rounded-lg',
                        collapsed ? 'justify-center px-0 py-2.5' : 'px-3 py-2.5'
                    )}
                >
                    <div className="h-8 w-8 shrink-0 rounded-full bg-muted flex items-center justify-center text-sm font-medium">
                        {user?.name.charAt(0).toUpperCase() ?? 'C'}
                    </div>
                    {!collapsed && (
                        <div className="flex-1 min-w-0">
                            <p className="text-sm font-medium truncate">{user?.name ?? 'Customer'}</p>
                            <p className="text-xs text-muted-foreground truncate">{user?.email ?? ''}</p>
                        </div>
                    )}
                </div>
            </div>
        </aside>
    )
}
