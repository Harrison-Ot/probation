import { Head, Link } from '@inertiajs/react';
import { login } from '@/routes';
export default function Welcome() {
    return (
        <main className="flex min-h-screen items-center justify-center bg-background p-8">
            <Head title="Probation Tracker" />
            <div className="max-w-lg space-y-6">
                <p className="text-sm font-semibold text-muted-foreground">
                    PRIVATE WORKSPACE
                </p>
                <h1 className="text-4xl font-semibold">
                    Every deadline. In view.
                </h1>
                <p className="text-muted-foreground">
                    Your cases, report preparation and court appearances,
                    together in one secure place.
                </p>
                <Link
                    href={login()}
                    className="inline-flex rounded-xl bg-primary px-6 py-3 font-semibold text-primary-foreground"
                >
                    Sign in to your workspace
                </Link>
            </div>
        </main>
    );
}
