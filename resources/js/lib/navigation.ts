import {
  LayoutDashboard,
  FileText,
  Mail,
  Heart,
  MessageSquare,
  Users,
  ShoppingCart,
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
  { title: 'Invitations', href: '/admin/invitations', icon: Mail },
  { title: 'Orders', href: '/admin/orders', icon: ShoppingCart },
  { title: 'Settings', href: '/settings', icon: Settings },
]

export function getNavItems(role: string | null | undefined): NavItem[] {
  return role === 'admin' ? adminNavItems : customerNavItems
}
