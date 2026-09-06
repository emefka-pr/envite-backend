import { Link, usePage } from '@inertiajs/react'
import { cn } from '@/lib/utils'
import { getNavItems } from '@/lib/navigation'
import type { InertiaSharedProps } from '@/types'

interface SidebarProps {
  currentPath?: string
}

export function Sidebar({ currentPath = '/dashboard' }: SidebarProps) {
  const { auth } = usePage<InertiaSharedProps>().props
  const user = auth.user
  const navItems = getNavItems(user?.role)

  return (
    <aside className="hidden md:flex md:flex-col md:w-64 lg:w-72 h-screen bg-card border-r fixed left-0 top-0 z-30">
      <div className="flex items-center gap-3 px-6 h-16 border-b">
        <div className="h-9 w-9 rounded-lg bg-primary flex items-center justify-center text-sm font-bold text-primary-foreground">
          W
        </div>
        <span className="font-semibold text-lg">WeddingInv</span>
      </div>

      <nav className="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
        {navItems.map((item) => {
          const Icon = item.icon
          const isActive = currentPath === item.href
          return (
            <Link
              key={item.title}
              href={item.href}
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

      <div className="px-3 py-4 border-t">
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
    </aside>
  )
}
