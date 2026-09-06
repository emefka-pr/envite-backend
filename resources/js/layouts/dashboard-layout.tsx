import { type ReactNode, useState } from 'react'
import { usePage } from '@inertiajs/react'
import { Sidebar } from '@/components/shared/sidebar'
import { MobileSidebar } from '@/components/shared/mobile-sidebar'
import { Topbar } from '@/components/shared/topbar'

interface DashboardLayoutProps {
  children: ReactNode
  title?: string
}

export function DashboardLayout({ children, title = 'Dashboard' }: DashboardLayoutProps) {
  const [mobileSidebarOpen, setMobileSidebarOpen] = useState(false)
  const { url } = usePage()

  return (
    <div className="min-h-screen bg-background">
      <Sidebar currentPath={url} />
      <MobileSidebar
        open={mobileSidebarOpen}
        onClose={() => setMobileSidebarOpen(false)}
        currentPath={url}
      />

      <div className="md:pl-64 lg:pl-72">
        <Topbar onMenuClick={() => setMobileSidebarOpen(true)} title={title} />
        <main className="p-4 md:p-6">
          {children}
        </main>
      </div>
    </div>
  )
}
