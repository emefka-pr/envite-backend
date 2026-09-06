import { router } from '@inertiajs/react'
import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
import { Card, CardContent } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import type { AdminUserRow } from '@/types'

interface UsersPageProps {
  users: {
    data: AdminUserRow[]
    links: unknown[]
    [key: string]: unknown
  }
}

const statusBadgeVariant: Record<AdminUserRow['status'], 'default' | 'secondary' | 'destructive'> = {
  active: 'default',
  inactive: 'secondary',
  suspended: 'destructive',
}

export default function AdminUsersPage({ users }: UsersPageProps) {
  const setStatus = (e: React.MouseEvent, user: AdminUserRow, status: AdminUserRow['status']) => {
    e.preventDefault()
    router.put(`/admin/users/${user.id}/status`, { status })
  }

  return (
    <DashboardLayout title="Customers">
      <PageHeader
        title="Customers"
        description="Manage registered customers. Suspend problematic accounts."
      />

      <Card>
        <CardContent className="p-5">
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b text-left text-muted-foreground">
                  <th className="pb-3 pr-4 font-medium">Name</th>
                  <th className="pb-3 pr-4 font-medium">Email</th>
                  <th className="pb-3 pr-4 font-medium">Phone</th>
                  <th className="pb-3 pr-4 font-medium">Status</th>
                  <th className="pb-3 pr-4 font-medium">Registered</th>
                  <th className="pb-3 font-medium">Actions</th>
                </tr>
              </thead>
              <tbody>
                {users.data.map((user) => (
                  <tr key={user.id} className="border-b last:border-0">
                    <td className="py-3 pr-4 font-medium">{user.name}</td>
                    <td className="py-3 pr-4">{user.email}</td>
                    <td className="py-3 pr-4">{user.phone ?? '—'}</td>
                    <td className="py-3 pr-4">
                      <Badge variant={statusBadgeVariant[user.status]}>
                        {user.status}
                      </Badge>
                    </td>
                    <td className="py-3 pr-4">{user.created_at}</td>
                    <td className="py-3">
                      <div className="flex items-center gap-2">
                        {user.status !== 'active' && (
                          <Button
                            variant="outline"
                            size="sm"
                            onClick={(e) => setStatus(e, user, 'active')}
                          >
                            Activate
                          </Button>
                        )}
                        {user.status !== 'suspended' && (
                          <Button
                            variant="destructive"
                            size="sm"
                            onClick={(e) => setStatus(e, user, 'suspended')}
                          >
                            Suspend
                          </Button>
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
                {users.data.length === 0 && (
                  <tr>
                    <td colSpan={6} className="py-8 text-center text-muted-foreground">
                      No customers registered yet.
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        </CardContent>
      </Card>
    </DashboardLayout>
  )
}
