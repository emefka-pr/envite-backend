import { useForm, usePage } from '@inertiajs/react'
import { AuthLayout } from '@/layouts/auth-layout'
import { Card, CardContent } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { MailCheck, AlertCircle } from 'lucide-react'
import { Separator } from '@/components/ui/separator'
import type { InertiaSharedProps } from '@/types'

interface VerifyEmailProps {
    status?: string | null
    email?: string
}

export default function VerifyEmailPage({ email }: VerifyEmailProps) {
    const page = usePage<InertiaSharedProps>()
    const flash = page.props.flash
    const { post, processing } = useForm({})

    return (
        <AuthLayout
            title="Verify your email"
            subtitle="One last step to get started"
        >
            <Card>
                <CardContent className="p-6 space-y-4">
                    <div className="flex justify-center">
                        <div className="h-12 w-12 rounded-full bg-primary/10 flex items-center justify-center">
                            <MailCheck className="h-6 w-6 text-primary" />
                        </div>
                    </div>

                    {flash?.success && (
                        <Alert>
                            <AlertCircle className="h-4 w-4" />
                            <AlertDescription>{flash.success}</AlertDescription>
                        </Alert>
                    )}
                    {flash?.error && (
                        <Alert variant="destructive">
                            <AlertCircle className="h-4 w-4" />
                            <AlertDescription>{flash.error}</AlertDescription>
                        </Alert>
                    )}

                    <p className="text-sm text-muted-foreground text-center">
                        Thanks for signing up! Please check your inbox at{' '}
                        <span className="font-medium text-foreground">{email || 'your email'}</span>{' '}
                        and click the verification link to activate your account.
                    </p>

                    <p className="text-sm text-muted-foreground text-center">
                        Didn&apos;t get the email? Check your spam folder or request a new link below.
                    </p>

                    <Button
                        className="w-full"
                        loading={processing}
                        onClick={() => post('/email/verify')}
                    >
                        Resend verification email
                    </Button>

                    <Separator className="my-2" />

                    <form action="/logout" method="post" className="text-center">
                        <span className="text-sm text-muted-foreground">
                            Wrong email?{' '}
                        </span>
                        <button type="submit" className="text-sm text-link hover:underline font-medium">
                            Sign out
                        </button>
                    </form>
                </CardContent>
            </Card>
        </AuthLayout>
    )
}
