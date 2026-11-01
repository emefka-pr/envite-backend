import { type ReactNode, useEffect, useState } from 'react'
import { usePage } from '@inertiajs/react'
import { Sidebar } from '@/components/shared/sidebar'
import { MobileSidebar } from '@/components/shared/mobile-sidebar'
import { Topbar } from '@/components/shared/topbar'

interface DashboardLayoutProps {
  children: ReactNode
  title?: string
}

const SIDEBAR_STORAGE_KEY = 'sidebar-collapsed'

function getInitialCollapsed(): boolean {
  if (typeof window === 'undefined') return false
  return localStorage.getItem(SIDEBAR_STORAGE_KEY) === 'true'
}

export function DashboardLayout({ children, title = 'Dashboard' }: DashboardLayoutProps) {
  const [mobileSidebarOpen, setMobileSidebarOpen] = useState(false)
  const [sidebarCollapsed, setSidebarCollapsed] = useState(getInitialCollapsed)
  const { url } = usePage()

  useEffect(() => {
    localStorage.setItem(SIDEBAR_STORAGE_KEY, String(sidebarCollapsed))
  }, [sidebarCollapsed])

  return (
    <div className="min-h-screen bg-background md:flex md:gap-4 md:p-4">
      <Sidebar currentPath={url} collapsed={sidebarCollapsed} />
      <MobileSidebar
        open={mobileSidebarOpen}
        onClose={() => setMobileSidebarOpen(false)}
        currentPath={url}
      />

      <div className="flex-1 min-w-0 flex flex-col">
        <Topbar
          onMenuClick={() => setMobileSidebarOpen(true)}
          onToggleSidebar={() => setSidebarCollapsed((prev) => !prev)}
          sidebarCollapsed={sidebarCollapsed}
          title={title}
        />
        <main className="flex-1 p-4 md:p-0 md:pt-4">
          {children}
        </main>
      </div>
    </div>
  )
}
