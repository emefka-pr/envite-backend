import { type ReactNode } from 'react'
import { cn } from '@/lib/utils'

interface AuthLayoutProps {
  children: ReactNode
  title: string
  subtitle: string
}

export function AuthLayout({ children, title, subtitle }: AuthLayoutProps) {
  return (
    <div className="flex min-h-screen">
      <div className="hidden lg:flex lg:w-1/2 flex-col items-center justify-center bg-primary p-12 text-primary-foreground">
        <div className="max-w-md">
          <div className="mb-8">
            <div className="flex items-center gap-3 mb-4">
              <div className="h-10 w-10 rounded-lg bg-white/20 flex items-center justify-center text-lg font-bold">
                W
              </div>
              <span className="text-xl font-semibold">WeddingInv</span>
            </div>
          </div>
          <h1 className="text-3xl font-bold mb-4">Create Your Dream Invitation</h1>
          <p className="text-white/70 text-lg leading-relaxed">
            A complete platform to design, publish, and manage beautiful digital wedding invitations.
          </p>
          <div className="mt-12 space-y-4">
            <div className="flex items-center gap-3 text-white/80">
              <div className="h-2 w-2 rounded-full bg-white/40" />
              <span>Choose from elegant templates</span>
            </div>
            <div className="flex items-center gap-3 text-white/80">
              <div className="h-2 w-2 rounded-full bg-white/40" />
              <span>Manage guests and RSVPs in one place</span>
            </div>
            <div className="flex items-center gap-3 text-white/80">
              <div className="h-2 w-2 rounded-full bg-white/40" />
              <span>Share your special day with ease</span>
            </div>
          </div>
        </div>
      </div>

      <div className="flex-1 flex items-center justify-center p-4 md:p-6">
        <div className="w-full max-w-md">
          <div className="lg:hidden flex items-center gap-3 mb-8 justify-center">
            <div className="h-10 w-10 rounded-lg bg-primary flex items-center justify-center text-lg font-bold text-primary-foreground">
              W
            </div>
            <span className="text-xl font-semibold">WeddingInv</span>
          </div>
          <div className={cn('text-center lg:text-left mb-8')}>
            <h1 className="text-2xl font-bold">{title}</h1>
            <p className="text-muted-foreground mt-1">{subtitle}</p>
          </div>
          {children}
        </div>
      </div>
    </div>
  )
}
