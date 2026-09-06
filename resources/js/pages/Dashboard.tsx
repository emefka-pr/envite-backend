import { Head } from '@inertiajs/react'
import type { PageProps } from '@/types'

export default function Dashboard({ auth }: PageProps) {
  return (
    <>
      <Head title="Dashboard" />
      <div className="p-8">
        <h1 className="text-2xl font-semibold">Dashboard</h1>
        <p className="text-muted-foreground">
          Inertia foundation is working. Welcome, {auth.user?.name ?? 'guest'}.
        </p>
      </div>
    </>
  )
}
