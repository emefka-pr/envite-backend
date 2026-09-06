import {
  LayoutDashboard,
  FileText,
  Mail,
  Heart,
  Users,
  ShoppingCart,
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
  { title: 'Guests & RSVPs', href: '#', icon: Heart },
]

export const adminNavItems: NavItem[] = [
  { title: 'Dashboard', href: '/admin', icon: LayoutDashboard },
  { title: 'Templates', href: '/admin/templates', icon: FileText },
  { title: 'Invitations', href: '/admin/invitations', icon: Mail },
  { title: 'Customers', href: '/admin/users', icon: Users },
  { title: 'Orders', href: '/admin/orders', icon: ShoppingCart },
]

export function getNavItems(role: string | null | undefined): NavItem[] {
  return role === 'admin' ? adminNavItems : customerNavItems
}
