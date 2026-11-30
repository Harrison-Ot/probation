import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import { store } from '@/routes/two-factor/login';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/input-error';

export default function TwoFactorChallenge() {
    const [recovery, setRecovery] = useState(false);
    return (
        <>
            <Head title="Two-factor authentication" />
            <Form
                {...store.form()}
                resetOnError
                resetOnSuccess
                className="space-y-5"
            >
                {({ errors, processing }) => (
                    <>
                        <Label htmlFor="challenge">
                            {recovery ? 'Recovery code' : 'Authentication code'}
                        </Label>
                        <Input
                            id="challenge"
                            key={String(recovery)}
                            name={recovery ? 'recovery_code' : 'code'}
                            autoComplete="one-time-code"
                            inputMode={recovery ? 'text' : 'numeric'}
                            required
                            autoFocus
                        />
                        <InputError
                            message={errors.code || errors.recovery_code}
                        />
                        <Button disabled={processing} className="w-full">
                            Verify and sign in
                        </Button>
                    </>
                )}
            </Form>
            <button
                type="button"
                className="mt-4 text-sm underline"
                onClick={() => setRecovery(!recovery)}
            >
                {recovery
                    ? 'Use an authentication code'
                    : 'Use a recovery code'}
            </button>
        </>
    );
}
TwoFactorChallenge.layout = {
    title: 'One more step.',
    description: 'Verify your identity to open your private workspace.',
};
