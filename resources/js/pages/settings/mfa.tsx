import { Form, Head } from '@inertiajs/react';
import { enable, confirm, regenerateRecoveryCodes } from '@/routes/two-factor';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/input-error';

export default function Mfa({
    authenticationRequired,
    enabled,
    qr,
    recoveryCodes,
}: {
    authenticationRequired: boolean;
    enabled: boolean;
    qr: string | null;
    recoveryCodes: string[];
}) {
    if (!authenticationRequired) {
        return (
            <div className="space-y-4">
                <Head title="Two-factor authentication" />
                <h2 className="text-2xl font-semibold">
                    MFA is temporarily disabled
                </h2>
                <p className="text-muted-foreground">
                    Sign in with your email and password. Your saved
                    authenticator configuration is retained for when MFA is
                    enabled again.
                </p>
            </div>
        );
    }
    return (
        <div className="max-w-xl space-y-6">
            <Head title="Two-factor authentication" />
            <h2 className="text-2xl font-semibold">Protect your workspace</h2>
            <p className="text-muted-foreground">
                MFA is required to access cases. Keep recovery codes somewhere
                safe, separate from this device.
            </p>
            {!qr && (
                <Form {...enable.form()}>
                    <Button>Set up authenticator</Button>
                </Form>
            )}
            {qr && !enabled && (
                <>
                    <div
                        className="w-fit rounded-xl bg-white p-4"
                        dangerouslySetInnerHTML={{ __html: qr }}
                    />
                    <Form {...confirm.form()} className="space-y-4">
                        {({ errors, processing }) => (
                            <>
                                <Label htmlFor="code">
                                    Six-digit authenticator code
                                </Label>
                                <Input
                                    id="code"
                                    name="code"
                                    inputMode="numeric"
                                    autoComplete="one-time-code"
                                    required
                                />
                                <InputError message={errors.code} />
                                <Button disabled={processing}>
                                    Confirm MFA
                                </Button>
                            </>
                        )}
                    </Form>
                </>
            )}
            {enabled && (
                <>
                    <p className="rounded-xl bg-primary/15 p-4 font-medium">
                        MFA is enabled.
                    </p>
                    <h3 className="font-semibold">One-use recovery codes</h3>
                    <ul className="grid gap-2 rounded-xl border p-5 font-mono text-sm">
                        {recoveryCodes.map((code) => (
                            <li key={code}>{code}</li>
                        ))}
                    </ul>
                    <Form {...regenerateRecoveryCodes.form()}>
                        <Button variant="outline">
                            Replace recovery codes
                        </Button>
                    </Form>
                </>
            )}
        </div>
    );
}
