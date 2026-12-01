import {
  LayoutDashboard,
  FileText,
  Layers,
  Mail,
  Heart,
  MessageSquare,
  Users,
  ShoppingCart,
  ScrollText,
  Settings,
  type LucideIcon,
} from 'lucide-react'

export interface NavItem {
  title: string
  href: string
  icon: LucideIcon
}

export const customerNavItems: NavItem[] = [
  { title: 'Dashboard', href: '/dashboard', icon: LayoutDashboard },
  { title: 'My Invitation', href: '/invitation/edit', icon: Mail },
  { title: 'Guests & RSVPs', href: '/invitation/guests', icon: Heart },
  { title: 'RSVP', href: '/invitation/rsvps', icon: MessageSquare },
  { title: 'Settings', href: '/settings', icon: Settings },
]

export const adminNavItems: NavItem[] = [
  { title: 'Dashboard', href: '/admin', icon: LayoutDashboard },
  { title: 'Users', href: '/admin/users', icon: Users },
  { title: 'Templates', href: '/admin/templates', icon: FileText },
  { title: 'Tiers', href: '/admin/tiers', icon: Layers },
  { title: 'Invitations', href: '/admin/invitations', icon: Mail },
  { title: 'Orders', href: '/admin/orders', icon: ShoppingCart },
  { title: 'Audit Logs', href: '/admin/audit-logs', icon: ScrollText },
  { title: 'Settings', href: '/settings', icon: Settings },
]

export function getNavItems(role: string | null | undefined): NavItem[] {
  return role === 'admin' ? adminNavItems : customerNavItems
}

/**
 * A menu item is active on its own page and on any sub-page below it.
 * The dashboard is exact-only, otherwise `/admin` would light up everywhere.
 */
export function isNavItemActive(item: NavItem, currentPath: string): boolean {
  if (currentPath === item.href) {
    return true
  }

  if (item.href === '/admin') {
    return false
  }

  return currentPath.startsWith(`${item.href}/`)
}
