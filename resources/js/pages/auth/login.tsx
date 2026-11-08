import { useForm, Link } from '@inertiajs/react'
import { AuthLayout } from '@/layouts/auth-layout'
import { Card, CardContent } from '@/components/ui/card'
import { Label } from '@/components/ui/label'
import { Input } from '@/components/ui/input'
import { PasswordInput } from '@/components/ui/password-input'
import { Button } from '@/components/ui/button'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { AlertCircle } from 'lucide-react'
import { Separator } from '@/components/ui/separator'

export default function LoginPage() {
    const { data, setData, post, processing, errors } = useForm({
        email: '',
        password: '',
        remember: false,
    })

    const formErrors: Record<string, string | undefined> = errors

    const submit = (e: React.FormEvent) => {
        e.preventDefault()
        post('/login')
    }

    return (
        <AuthLayout
            title="Welcome back"
            subtitle="Sign in to continue to your dashboard"
        >
            <Card>
                <CardContent className="p-6">
                    {(formErrors.email || formErrors.password || formErrors._form) && (
                        <Alert variant="destructive" className="mb-4">
                            <AlertCircle className="h-4 w-4" />
                            <AlertDescription>
                                {formErrors._form || formErrors.email || formErrors.password || 'Please check your input.'}
                            </AlertDescription>
                        </Alert>
                    )}

                    <form onSubmit={submit} className="space-y-4">
                        <div className="space-y-3">
                            <Label htmlFor="email">Email</Label>
                            <Input
                                id="email"
                                type="email"
                                placeholder="Enter your email"
                                value={data.email}
                                onChange={(e) => setData('email', e.target.value)}
                                error={errors.email}
                                disabled={processing}
                            />
                            {errors.email && (
                                <p className="text-xs text-destructive">{errors.email}</p>
                            )}
                        </div>

                        <div className="space-y-3">
                            <div className="flex items-center justify-between">
                                <Label htmlFor="password">Password</Label>
                                <a href="/forgot-password" className="text-xs text-link hover:underline">
                                    Forgot password?
                                </a>
                            </div>
                            <PasswordInput
                                id="password"
                                placeholder="Enter your password"
                                value={data.password}
                                onChange={(e) => setData('password', e.target.value)}
                                error={errors.password}
                                disabled={processing}
                            />
                            {errors.password && (
                                <p className="text-xs text-destructive">{errors.password}</p>
                            )}
                        </div>

                        <div className="flex items-center gap-2">
                            <input
                                id="remember"
                                type="checkbox"
                                checked={data.remember}
                                onChange={(e) => setData('remember', e.target.checked)}
                                className="h-4 w-4 rounded border-input text-primary focus:ring-ring"
                                disabled={processing}
                            />
                            <Label htmlFor="remember" className="text-sm font-normal">
                                Remember me
                            </Label>
                        </div>

                        <Button type="submit" className="w-full" loading={processing}>
                            Sign In
                        </Button>
                    </form>

                    <Separator className="my-6" />

                    <p className="text-center text-sm text-muted-foreground">
                        Don&apos;t have an account?{' '}
                        <Link href="/register" className="text-link hover:underline font-medium">
                            Create an account
                        </Link>
                    </p>
                </CardContent>
            </Card>
        </AuthLayout>
    )
}
