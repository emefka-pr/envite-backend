import { useForm, Link } from '@inertiajs/react'
import { AuthLayout } from '@/layouts/auth-layout'
import { Card, CardContent } from '@/components/ui/card'
import { Label } from '@/components/ui/label'
import { Input } from '@/components/ui/input'
import { PasswordInput } from '@/components/ui/password-input'
import { Button } from '@/components/ui/button'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { AlertCircle } from 'lucide-react'

interface ResetPasswordPageProps {
  token: string
  email: string
}

export default function ResetPasswordPage({ token, email }: ResetPasswordPageProps) {
  const { data, setData, post, processing, errors, reset } = useForm({
    token,
    email,
    password: '',
    password_confirmation: '',
  })

  const submit = (e: React.FormEvent) => {
    e.preventDefault()
    post('/reset-password', {
      onFinish: () => reset('password', 'password_confirmation'),
    })
  }

  return (
    <AuthLayout
      title="Atur ulang password"
      subtitle="Buat password baru untuk akun Anda."
    >
      <Card>
        <CardContent className="p-6">
          {(errors.email || errors.password || errors.token) && (
            <Alert variant="destructive" className="mb-4">
              <AlertCircle className="h-4 w-4" />
              <AlertDescription>
                {errors.email || errors.password || errors.token || 'Periksa kembali isian Anda.'}
              </AlertDescription>
            </Alert>
          )}

          <form onSubmit={submit} className="space-y-4">
            <div className="space-y-3">
              <Label htmlFor="email">Email</Label>
              <Input
                id="email"
                type="email"
                value={data.email}
                onChange={(e) => setData('email', e.target.value)}
                error={errors.email}
                disabled={processing}
                autoComplete="email"
              />
              {errors.email && <p className="text-xs text-destructive">{errors.email}</p>}
            </div>

            <div className="space-y-3">
              <Label htmlFor="password">Password Baru</Label>
              <PasswordInput
                id="password"
                value={data.password}
                onChange={(e) => setData('password', e.target.value)}
                error={errors.password}
                disabled={processing}
                autoComplete="new-password"
                placeholder="Minimal 8 karakter"
              />
              {errors.password && <p className="text-xs text-destructive">{errors.password}</p>}
            </div>

            <div className="space-y-3">
              <Label htmlFor="password_confirmation">Konfirmasi Password Baru</Label>
              <PasswordInput
                id="password_confirmation"
                value={data.password_confirmation}
                onChange={(e) => setData('password_confirmation', e.target.value)}
                disabled={processing}
                autoComplete="new-password"
                placeholder="Ulangi password baru"
              />
            </div>

            <Button type="submit" className="w-full" loading={processing}>
              Simpan Password Baru
            </Button>
          </form>

          <p className="mt-6 text-center text-sm text-muted-foreground">
            <Link href="/login" className="text-link hover:underline font-medium">
              Kembali ke login
            </Link>
          </p>
        </CardContent>
      </Card>
    </AuthLayout>
  )
}