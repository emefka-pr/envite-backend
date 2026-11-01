import { useForm, usePage } from '@inertiajs/react'
import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { PasswordInput } from '@/components/ui/password-input'
import { Label } from '@/components/ui/label'
import { Badge } from '@/components/ui/badge'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { AlertCircle, CheckCircle2 } from 'lucide-react'
import type { InertiaSharedProps } from '@/types'

interface ProfileProps {
  name: string
  email: string
  phone?: string | null
  role: 'admin' | 'customer'
}

interface SettingsPageProps {
  profile: ProfileProps
}

export default function SettingsPage({ profile }: SettingsPageProps) {
  const { flash } = usePage<InertiaSharedProps>().props

  const profileForm = useForm({
    name: profile.name,
    email: profile.email,
    phone: profile.phone ?? '',
  })

  const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
  })

  const submitProfile = (e: React.FormEvent) => {
    e.preventDefault()
    profileForm.put('/settings/profile', { preserveScroll: true })
  }

  const submitPassword = (e: React.FormEvent) => {
    e.preventDefault()
    passwordForm.put('/settings/password', {
      preserveScroll: true,
      onSuccess: () => passwordForm.reset(),
    })
  }

  return (
    <DashboardLayout title="Settings">
      <PageHeader title="Settings" description="Manage your account details and password." />

      {flash.success && (
        <Alert variant="success" className="mb-6">
          <CheckCircle2 className="h-4 w-4" />
          <AlertDescription>{flash.success}</AlertDescription>
        </Alert>
      )}

      <div className="grid gap-6 lg:grid-cols-2">
        <Card>
          <CardHeader>
            <CardTitle>Profile</CardTitle>
            <CardDescription>Update your name, email, and phone number.</CardDescription>
          </CardHeader>
          <CardContent>
            <form onSubmit={submitProfile} className="space-y-4">
              <div className="flex items-center gap-2 text-sm">
                <span className="text-muted-foreground">Role</span>
                <Badge variant={profile.role === 'admin' ? 'default' : 'secondary'}>
                  {profile.role}
                </Badge>
              </div>

              <div className="space-y-3">
                <Label htmlFor="name">Name</Label>
                <Input
                  id="name"
                  value={profileForm.data.name}
                  onChange={(e) => profileForm.setData('name', e.target.value)}
                  error={profileForm.errors.name}
                  disabled={profileForm.processing}
                />
                {profileForm.errors.name && (
                  <p className="text-xs text-destructive">{profileForm.errors.name}</p>
                )}
              </div>

              <div className="space-y-3">
                <Label htmlFor="email">Email</Label>
                <Input
                  id="email"
                  type="email"
                  value={profileForm.data.email}
                  onChange={(e) => profileForm.setData('email', e.target.value)}
                  error={profileForm.errors.email}
                  disabled={profileForm.processing}
                />
                {profileForm.errors.email && (
                  <p className="text-xs text-destructive">{profileForm.errors.email}</p>
                )}
              </div>

              <div className="space-y-3">
                <Label htmlFor="phone">Phone</Label>
                <Input
                  id="phone"
                  value={profileForm.data.phone}
                  onChange={(e) => profileForm.setData('phone', e.target.value)}
                  error={profileForm.errors.phone}
                  disabled={profileForm.processing}
                />
                {profileForm.errors.phone && (
                  <p className="text-xs text-destructive">{profileForm.errors.phone}</p>
                )}
              </div>

              <Button type="submit" loading={profileForm.processing}>
                Save Profile
              </Button>
            </form>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>Password</CardTitle>
            <CardDescription>Use a strong password to keep your account secure.</CardDescription>
          </CardHeader>
          <CardContent>
            <form onSubmit={submitPassword} className="space-y-4">
              {Object.keys(passwordForm.errors).length > 0 && (
                <Alert variant="destructive">
                  <AlertCircle className="h-4 w-4" />
                  <AlertDescription>Please fix the errors below.</AlertDescription>
                </Alert>
              )}

              <div className="space-y-3">
                <Label htmlFor="current_password">Current Password</Label>
                <PasswordInput
                  id="current_password"
                  value={passwordForm.data.current_password}
                  onChange={(e) => passwordForm.setData('current_password', e.target.value)}
                  error={passwordForm.errors.current_password}
                  disabled={passwordForm.processing}
                  autoComplete="current-password"
                />
                {passwordForm.errors.current_password && (
                  <p className="text-xs text-destructive">{passwordForm.errors.current_password}</p>
                )}
              </div>

              <div className="space-y-3">
                <Label htmlFor="password">New Password</Label>
                <PasswordInput
                  id="password"
                  value={passwordForm.data.password}
                  onChange={(e) => passwordForm.setData('password', e.target.value)}
                  error={passwordForm.errors.password}
                  disabled={passwordForm.processing}
                  autoComplete="new-password"
                />
                {passwordForm.errors.password && (
                  <p className="text-xs text-destructive">{passwordForm.errors.password}</p>
                )}
              </div>

              <div className="space-y-3">
                <Label htmlFor="password_confirmation">Confirm New Password</Label>
                <PasswordInput
                  id="password_confirmation"
                  value={passwordForm.data.password_confirmation}
                  onChange={(e) => passwordForm.setData('password_confirmation', e.target.value)}
                  disabled={passwordForm.processing}
                  autoComplete="new-password"
                />
              </div>

              <Button type="submit" loading={passwordForm.processing}>
                Update Password
              </Button>
            </form>
          </CardContent>
        </Card>
      </div>
    </DashboardLayout>
  )
}
