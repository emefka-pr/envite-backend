import { LayoutDashboard, Mail, Heart, type LucideIcon } from 'lucide-react'

export interface NavItem {
  title: string
  href: string
  icon: LucideIcon
}

export const navItems: NavItem[] = [
  { title: 'Dashboard', href: '/dashboard', icon: LayoutDashboard },
  { title: 'My Invitation', href: '/invitation/edit', icon: Mail },
  { title: 'Guests & RSVPs', href: '#', icon: Heart },
]
