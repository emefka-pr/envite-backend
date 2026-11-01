import { ChevronDown, type LucideIcon } from 'lucide-react'
import {
    DropdownMenu,
    DropdownMenuTrigger,
    DropdownMenuContent,
    DropdownMenuItem,
} from '@/components/ui/dropdown-menu'
import { cn } from '@/lib/utils'

export interface ActionMenuItem {
    label: string
    icon?: LucideIcon
    onSelect: () => void
    variant?: 'default' | 'destructive'
}

interface ActionMenuProps {
    items: ActionMenuItem[]
    label?: string
}

/**
 * Standard "Action" dropdown for table action columns.
 *
 * Renders a single button that opens a portal-mounted menu (so it is never
 * clipped by `overflow-x-auto` table wrappers). Use this for every table
 * action column with two or more actions.
 */
export function ActionMenu({ items, label = 'Action' }: ActionMenuProps) {
    if (items.length === 0) return null

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                className="inline-flex h-9 items-center gap-1.5 rounded-md border border-input bg-card px-3 text-sm font-medium hover:bg-muted transition-colors cursor-pointer"
                aria-label={label}
            >
                {label}
                <ChevronDown className="h-4 w-4" />
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" portal>
                {items.map((item) => {
                    const Icon = item.icon
                    return (
                        <DropdownMenuItem
                            key={item.label}
                            onClick={item.onSelect}
                            className={cn(
                                item.variant === 'destructive' && 'text-destructive hover:bg-destructive/10'
                            )}
                        >
                            {Icon && <Icon className="h-4 w-4" />}
                            {item.label}
                        </DropdownMenuItem>
                    )
                })}
            </DropdownMenuContent>
        </DropdownMenu>
    )
}
