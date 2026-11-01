import { useState } from 'react'
import { router, useForm, usePage } from '@inertiajs/react'
import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
import { Card, CardContent } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Combobox } from '@/components/ui/combobox'
import { PasswordInput } from '@/components/ui/password-input'
import { Label } from '@/components/ui/label'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { AlertCircle, Ban, CheckCircle, Pencil, X } from 'lucide-react'
import { ActionMenu, type ActionMenuItem } from '@/components/shared/action-menu'
import type { AdminUserRow, InertiaSharedProps } from '@/types'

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

const roleBadgeVariant: Record<AdminUserRow['role'], 'default' | 'secondary'> = {
  admin: 'default',
  customer: 'secondary',
}

function userActions(
  user: AdminUserRow,
  isSelf: boolean,
  onEdit: (user: AdminUserRow) => void,
  onStatus: (user: AdminUserRow, status: AdminUserRow['status']) => void
): ActionMenuItem[] {
  const items: ActionMenuItem[] = [
    { label: 'Edit', icon: Pencil, onSelect: () => onEdit(user) },
  ]

  if (!isSelf && user.status !== 'active') {
    items.push({ label: 'Activate', icon: CheckCircle, onSelect: () => onStatus(user, 'active') })
  }

  if (!isSelf && user.status !== 'suspended') {
    items.push({
      label: 'Suspend',
      icon: Ban,
      variant: 'destructive',
      onSelect: () => onStatus(user, 'suspended'),
    })
  }

  return items
}

export default function AdminUsersPage({ users }: UsersPageProps) {
  const { auth } = usePage<InertiaSharedProps>().props
  const currentUserId = auth.user?.id
  const [editing, setEditing] = useState<AdminUserRow | null>(null)

  const setStatus = (user: AdminUserRow, status: AdminUserRow['status']) => {
    router.put(`/admin/users/${user.id}/status`, { status })
  }

  return (
    <DashboardLayout title="Users">
      <PageHeader
        title="Users"
        description="Manage all registered accounts. Edit profiles, change roles, and control status."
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
                  <th className="pb-3 pr-4 font-medium">Role</th>
                  <th className="pb-3 pr-4 font-medium">Status</th>
                  <th className="pb-3 pr-4 font-medium">Registered</th>
                  <th className="pb-3 font-medium">Actions</th>
                </tr>
              </thead>
              <tbody>
                {users.data.map((user) => {
                  const isSelf = user.id === currentUserId
                  return (
                    <tr key={user.id} className="border-b last:border-0">
                      <td className="py-3 pr-4 font-medium">
                        {user.name}
                        {isSelf && (
                          <span className="ml-2 text-xs font-normal text-muted-foreground">(you)</span>
                        )}
                      </td>
                      <td className="py-3 pr-4">{user.email}</td>
                      <td className="py-3 pr-4">{user.phone ?? '—'}</td>
                      <td className="py-3 pr-4">
                        <Badge variant={roleBadgeVariant[user.role]}>{user.role}</Badge>
                      </td>
                      <td className="py-3 pr-4">
                        <Badge variant={statusBadgeVariant[user.status]}>{user.status}</Badge>
                      </td>
                      <td className="py-3 pr-4">{user.created_at}</td>
                      <td className="py-3">
                        <ActionMenu items={userActions(user, isSelf, setEditing, setStatus)} />
                      </td>
                    </tr>
                  )
                })}
                {users.data.length === 0 && (
                  <tr>
                    <td colSpan={7} className="py-8 text-center text-muted-foreground">
                      No users registered yet.
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        </CardContent>
      </Card>

      {editing && (
        <EditUserModal
          user={editing}
          isSelf={editing.id === currentUserId}
          onClose={() => setEditing(null)}
        />
      )}
    </DashboardLayout>
  )
}

interface EditUserModalProps {
  user: AdminUserRow
  isSelf: boolean
  onClose: () => void
}

function EditUserModal({ user, isSelf, onClose }: EditUserModalProps) {
  const { data, setData, put, processing, errors, reset } = useForm({
    name: user.name,
    email: user.email,
    phone: user.phone ?? '',
    role: user.role,
    password: '',
    password_confirmation: '',
  })

  const submit = (e: React.FormEvent) => {
    e.preventDefault()
    put(`/admin/users/${user.id}`, {
      onSuccess: () => {
        reset()
        onClose()
      },
    })
  }

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div className="absolute inset-0 bg-black/50" onClick={onClose} role="presentation" />

      <div className="relative z-10 w-full max-w-md rounded-2xl border bg-card shadow-lg">
        <div className="flex items-center justify-between px-6 h-16 border-b">
          <h2 className="font-semibold">Edit User</h2>
          <button
            type="button"
            onClick={onClose}
            className="h-9 w-9 flex items-center justify-center rounded-md hover:bg-muted cursor-pointer"
            aria-label="Close"
          >
            <X className="h-4 w-4" />
          </button>
        </div>

        <form onSubmit={submit} className="p-6 space-y-4">
          {Object.keys(errors).length > 0 && (
            <Alert variant="destructive">
              <AlertCircle className="h-4 w-4" />
              <AlertDescription>Please fix the errors below.</AlertDescription>
            </Alert>
          )}

          <div className="space-y-3">
            <Label htmlFor="name">Name</Label>
            <Input
              id="name"
              value={data.name}
              onChange={(e) => setData('name', e.target.value)}
              error={errors.name}
              disabled={processing}
            />
            {errors.name && <p className="text-xs text-destructive">{errors.name}</p>}
          </div>

          <div className="space-y-3">
            <Label htmlFor="email">Email</Label>
            <Input
              id="email"
              type="email"
              value={data.email}
              onChange={(e) => setData('email', e.target.value)}
              error={errors.email}
              disabled={processing}
            />
            {errors.email && <p className="text-xs text-destructive">{errors.email}</p>}
          </div>

          <div className="space-y-3">
            <Label htmlFor="phone">Phone</Label>
            <Input
              id="phone"
              value={data.phone}
              onChange={(e) => setData('phone', e.target.value)}
              error={errors.phone}
              disabled={processing}
            />
            {errors.phone && <p className="text-xs text-destructive">{errors.phone}</p>}
          </div>

          <div className="space-y-3">
            <Label htmlFor="role">Role</Label>
            <Combobox
              id="role"
              value={data.role}
              onChange={(v) => setData('role', v as AdminUserRow['role'])}
              disabled={processing || isSelf}
              searchable={false}
              options={[
                { value: 'customer', label: 'customer' },
                { value: 'admin', label: 'admin' },
              ]}
            />
            {isSelf && (
              <p className="text-xs text-muted-foreground">You cannot change your own role.</p>
            )}
            {errors.role && <p className="text-xs text-destructive">{errors.role}</p>}
          </div>

          <div className="space-y-3 border-t pt-4">
            <Label htmlFor="password">New Password</Label>
            <PasswordInput
              id="password"
              value={data.password}
              onChange={(e) => setData('password', e.target.value)}
              error={errors.password}
              disabled={processing}
              autoComplete="new-password"
              placeholder="Leave blank to keep current password"
            />
            {errors.password && <p className="text-xs text-destructive">{errors.password}</p>}
          </div>

          <div className="space-y-3">
            <Label htmlFor="password_confirmation">Confirm New Password</Label>
            <PasswordInput
              id="password_confirmation"
              value={data.password_confirmation}
              onChange={(e) => setData('password_confirmation', e.target.value)}
              disabled={processing}
              autoComplete="new-password"
              placeholder="Repeat new password"
            />
          </div>

          <div className="flex justify-end gap-3 pt-2">
            <Button type="button" variant="outline" onClick={onClose} disabled={processing}>
              Cancel
            </Button>
            <Button type="submit" loading={processing}>
              Save Changes
            </Button>
          </div>
        </form>
      </div>
    </div>
  )
}
