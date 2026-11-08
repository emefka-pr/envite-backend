import { useForm, Link } from '@inertiajs/react'
import { AuthLayout } from '@/layouts/auth-layout'
import { Card, CardContent } from '@/components/ui/card'
import { Label } from '@/components/ui/label'
import { Input } from '@/components/ui/input'
import { Button } from '@/components/ui/button'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { AlertCircle, CheckCircle } from 'lucide-react'

interface ForgotPasswordPageProps {
  status?: string | null
}

export default function ForgotPasswordPage({ status }: ForgotPasswordPageProps) {
  const { data, setData, post, processing, errors, recentlySuccessful } = useForm({
    email: '',
  })

  const submit = (e: React.FormEvent) => {
    e.preventDefault()
    post('/forgot-password')
  }

  return (
    <AuthLayout
      title="Lupa password?"
      subtitle="Masukkan email akun Anda dan kami akan mengirim tautan untuk mengatur ulang password."
    >
      <Card>
        <CardContent className="p-6">
          {(recentlySuccessful || status) && (
            <Alert className="mb-4 border-emerald-200 bg-emerald-50 text-emerald-800">
              <CheckCircle className="h-4 w-4" />
              <AlertDescription>
                Jika email tersebut terdaftar, kami sudah mengirim tautan untuk mengatur ulang password.
                Periksa kotak masuk Anda.
              </AlertDescription>
            </Alert>
          )}

          {errors.email && (
            <Alert variant="destructive" className="mb-4">
              <AlertCircle className="h-4 w-4" />
              <AlertDescription>{errors.email}</AlertDescription>
            </Alert>
          )}

          <form onSubmit={submit} className="space-y-4">
            <div className="space-y-3">
              <Label htmlFor="email">Email</Label>
              <Input
                id="email"
                type="email"
                placeholder="Email akun Anda"
                value={data.email}
                onChange={(e) => setData('email', e.target.value)}
                error={errors.email}
                disabled={processing}
                autoComplete="email"
              />
              {errors.email && <p className="text-xs text-destructive">{errors.email}</p>}
            </div>

            <Button type="submit" className="w-full" loading={processing}>
              Kirim Tautan Reset
            </Button>
          </form>

          <p className="mt-6 text-center text-sm text-muted-foreground">
            Ingat password Anda?{' '}
            <Link href="/login" className="text-link hover:underline font-medium">
              Kembali ke login
            </Link>
          </p>
        </CardContent>
      </Card>
    </AuthLayout>
  )
}