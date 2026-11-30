import { Head, Link } from '@inertiajs/react';
import { ArrowUpRight } from 'lucide-react';
import InstallApp from '@/components/install-app';
import AppLogoIcon from '@/components/app-logo-icon';
import { login } from '@/routes';

export default function Welcome() {
    return (
        <main className="relative isolate flex min-h-svh flex-col bg-[#14231d] text-[#fffdf6]">
            <Head title="Probation Tracker">
                <meta
                    name="description"
                    content="Your private workspace for cases, reports and court dates."
                />
            </Head>

            <img
                src="/home-workspace.jpg"
                alt="A quiet office with glass meeting rooms and natural light"
                width="1600"
                height="1068"
                fetchPriority="high"
                className="absolute inset-0 -z-20 size-full object-cover object-[65%_center]"
            />
            <div className="absolute inset-0 -z-10 bg-black/45" />
            <div className="absolute inset-0 -z-10 bg-linear-to-t from-[#10231c] via-[#10231c]/25 to-transparent" />

            <header className="flex items-center gap-3 px-7 py-8 sm:px-12 lg:px-20">
                <AppLogoIcon className="size-9" />
                <p className="text-sm font-medium tracking-wide">
                    Probation Tracker
                </p>
            </header>

            <div className="flex flex-1 items-end px-7 pt-28 pb-12 sm:px-12 sm:pb-16 lg:px-20 lg:pb-20">
                <div className="flex w-full flex-col items-start justify-between gap-10 lg:flex-row lg:items-end lg:gap-16">
                    <div className="flex max-w-3xl flex-col gap-5">
                        <p className="text-[11px] font-medium tracking-[0.22em] text-[#d4e0d8] uppercase">
                            Your working day, in order.
                        </p>
                        <h1 className="font-serif text-6xl leading-[0.98] tracking-[-0.045em] sm:text-8xl lg:text-9xl">
                            A clearer day
                            <br />
                            starts here.
                        </h1>
                        <p className="max-w-sm text-sm leading-7 text-[#d4e0d8] sm:text-base">
                            Your cases, reports and court dates.
                            <br />
                            One quiet place to keep them in view.
                        </p>
                    </div>

                    <div className="flex flex-col gap-5">
                        <Link
                            href={login()}
                            className="group inline-flex min-h-14 shrink-0 items-center justify-between gap-16 border-b border-[#fffdf6]/60 py-4 text-base font-medium transition-colors hover:border-[#bce59c] hover:text-[#bce59c] focus-visible:outline-[#bce59c] lg:mb-2"
                        >
                            Sign in
                            <ArrowUpRight
                                className="size-6 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5 motion-reduce:transform-none"
                                aria-hidden="true"
                            />
                        </Link>
                        <InstallApp />
                    </div>
                </div>
            </div>
        </main>
    );
}
