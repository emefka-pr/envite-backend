import { Menu, LogOut, Moon, Sun } from 'lucide-react'
import { router, usePage } from '@inertiajs/react'
import {
    DropdownMenu,
    DropdownMenuTrigger,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu'
import { useTheme } from '@/hooks/use-theme'
import type { InertiaSharedProps } from '@/types'

interface TopbarProps {
    onMenuClick: () => void
    title?: string
}

export function Topbar({ onMenuClick, title = 'Dashboard' }: TopbarProps) {
    const { auth } = usePage<InertiaSharedProps>().props
    const { theme, toggleTheme } = useTheme()
    const user = auth.user
    const initials = user?.name
        ? user.name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2)
        : 'C'

    const handleLogout = () => {
        router.post('/logout')
    }

    return (
        <header className="sticky top-0 z-20 h-16 border-b bg-card/80 backdrop-blur-sm">
            <div className="flex items-center justify-between h-full px-4 md:px-6">
                <div className="flex items-center gap-4">
                    <button
                        onClick={onMenuClick}
                        className="md:hidden h-9 w-9 flex items-center justify-center rounded-md hover:bg-muted cursor-pointer"
                        aria-label="Open menu"
                    >
                        <Menu className="h-5 w-5" />
                    </button>
                    <h2 className="text-lg font-semibold">{title}</h2>
                </div>

                <div className="flex items-center gap-3">
                    <DropdownMenu>
                        <DropdownMenuTrigger className="h-9 w-9 flex items-center justify-center rounded-full hover:ring-2 hover:ring-ring transition-all cursor-pointer" aria-label="User menu">
                            <div className="h-8 w-8 rounded-full bg-primary flex items-center justify-center text-sm font-medium text-primary-foreground">
                                {initials}
                            </div>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                            {user && (
                                <div className="px-3 py-2">
                                    <p className="text-sm font-medium truncate">{user.name}</p>
                                    <p className="text-xs text-muted-foreground truncate">{user.email}</p>
                                </div>
                            )}
                            <DropdownMenuSeparator />
                            <DropdownMenuItem onClick={toggleTheme}>
                                {theme === 'dark' ? <Sun className="h-4 w-4" /> : <Moon className="h-4 w-4" />}
                                {theme === 'dark' ? 'Light Mode' : 'Dark Mode'}
                            </DropdownMenuItem>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem onClick={handleLogout} className="text-destructive hover:bg-destructive/10">
                                <LogOut className="h-4 w-4" />
                                Sign out
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>
        </header>
    )
}
