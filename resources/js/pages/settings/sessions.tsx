import { Form, Head } from '@inertiajs/react';
import { destroy } from '@/routes/sessions';
import { Button } from '@/components/ui/button';
import PasswordInput from '@/components/password-input';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
type Session = {
    current: boolean;
    ip: string;
    agent: string;
    last_active: number;
};
export default function Sessions({ sessions }: { sessions: Session[] }) {
    return (
        <div className="space-y-6">
            <Head title="Devices and sessions" />
            <h2 className="text-2xl font-semibold">Devices and sessions</h2>
            <p className="text-muted-foreground">
                Sign out other devices if a device is lost or no longer trusted.
            </p>
            <ul className="space-y-3">
                {sessions.map((session, index) => (
                    <li key={index} className="rounded-xl border p-4">
                        <p className="font-medium">
                            {session.current ? 'This device' : 'Other device'} ·{' '}
                            {session.ip}
                        </p>
                        <p className="text-xs break-all text-muted-foreground">
                            {session.agent}
                        </p>
                        <p className="text-sm">
                            Last active{' '}
                            {new Date(
                                session.last_active * 1000,
                            ).toLocaleString('en-KE', {
                                timeZone: 'Africa/Nairobi',
                            })}
                        </p>
                    </li>
                ))}
            </ul>
            <Form {...destroy.form()} className="space-y-4">
                {({ errors, processing }) => (
                    <>
                        <Label htmlFor="revoke-password">
                            Current password
                        </Label>
                        <PasswordInput
                            id="revoke-password"
                            name="password"
                            required
                            autoComplete="current-password"
                        />
                        <InputError message={errors.password} />
                        <Button disabled={processing}>
                            Sign out other devices
                        </Button>
                    </>
                )}
            </Form>
        </div>
    );
}
