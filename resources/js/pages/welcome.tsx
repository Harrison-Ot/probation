import { Head, Link } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowRight,
    BellRing,
    CalendarDays,
    Check,
    ClipboardCheck,
    LockKeyhole,
    Scale,
} from 'lucide-react';
import { login } from '@/routes';

const features = [
    {
        number: '01',
        icon: ClipboardCheck,
        title: 'A clearer case picture.',
        description:
            'Keep case details, report progress and preparation checklists together. Pick up exactly where you left off.',
    },
    {
        number: '02',
        icon: CalendarDays,
        title: 'Make room for what’s next.',
        description:
            'See report deadlines and court appearances in one calendar, so the next commitment is always in view.',
    },
    {
        number: '03',
        icon: BellRing,
        title: 'A timely nudge.',
        description:
            'Plan ahead with reminders that fit your working day, with in-app updates and optional email notifications.',
    },
];

export default function Welcome() {
    return (
        <div className="min-h-screen bg-[#f6f7f2] text-[#172b24] selection:bg-[#c6ef94] selection:text-[#172b24] dark:bg-[#111b16] dark:text-[#eef3e9]">
            <Head title="Every deadline. In view.">
                <meta
                    name="description"
                    content="A focused workspace for probation case management, report preparation and court deadlines."
                />
            </Head>
            <a
                href="#main-content"
                className="sr-only z-50 rounded-lg bg-white p-4 text-black focus:not-sr-only focus:absolute focus:top-4 focus:left-4"
            >
                Skip to content
            </a>

            <header className="mx-auto flex max-w-7xl items-center justify-between gap-4 px-6 py-6 sm:px-10 lg:px-12">
                <div className="flex items-center gap-3">
                    <span className="flex size-10 items-center justify-center rounded-xl bg-[#183e2c] text-[#c6ef94] dark:bg-[#c6ef94] dark:text-[#183e2c]">
                        <Scale className="size-5" aria-hidden="true" />
                    </span>
                    <span className="text-lg font-semibold tracking-tight">
                        Probation
                        <span className="font-normal opacity-60"> Tracker</span>
                    </span>
                </div>
                <nav
                    aria-label="Main navigation"
                    className="flex items-center gap-8"
                >
                    <a
                        href="#workspace"
                        className="hidden text-sm font-medium opacity-70 transition-opacity hover:opacity-100 sm:inline-flex"
                    >
                        The workspace
                    </a>
                    <Link
                        href={login()}
                        className="inline-flex min-h-11 items-center gap-2 rounded-full border border-[#183e2c]/20 px-5 py-2 text-sm font-semibold transition-colors hover:bg-[#183e2c] hover:text-white dark:border-white/20 dark:hover:bg-white/10"
                    >
                        Sign in{' '}
                        <ArrowRight className="size-4" aria-hidden="true" />
                    </Link>
                </nav>
            </header>

            <main id="main-content">
                <section className="mx-auto grid max-w-7xl items-center gap-12 px-6 pt-10 pb-16 sm:px-10 sm:pt-16 lg:grid-cols-[1.05fr_1fr] lg:gap-14 lg:px-12 lg:pt-12 lg:pb-24">
                    <div className="flex flex-col items-start gap-7 lg:py-8">
                        <p className="inline-flex items-center gap-2.5 text-xs font-semibold tracking-[0.18em] uppercase">
                            <span className="size-2 rounded-full bg-[#368c4e] dark:bg-[#c6ef94]" />
                            A little clarity. Every day.
                        </p>
                        <h1 className="max-w-xl text-5xl leading-[1.06] font-medium tracking-[-0.055em] sm:text-6xl xl:text-7xl">
                            Every deadline.
                            <br />
                            <span className="font-serif text-[#438453] italic dark:text-[#c6ef94]">
                                In view.
                            </span>
                            <br />
                            More peace of mind.
                        </h1>
                        <p className="max-w-md text-base leading-8 text-[#5b6c61] sm:text-lg dark:text-[#acbdb0]">
                            Important work deserves a clearer day. Bring your
                            cases, reports and court appearances together in one
                            focused workspace.
                        </p>
                        <div className="flex flex-wrap items-center gap-5 pt-1">
                            <Link
                                href={login()}
                                className="group inline-flex min-h-13 items-center gap-5 rounded-full bg-[#183e2c] px-7 py-3.5 text-sm font-semibold text-white transition-colors hover:bg-[#28583e] dark:bg-[#c6ef94] dark:text-[#183e2c] dark:hover:bg-[#d8f7b4]"
                            >
                                Open your workspace
                                <ArrowRight
                                    className="size-4 transition-transform group-hover:translate-x-1 motion-reduce:transform-none"
                                    aria-hidden="true"
                                />
                            </Link>
                            <a
                                href="#workspace"
                                className="inline-flex min-h-11 items-center gap-2 text-sm font-medium"
                            >
                                Take a look{' '}
                                <ArrowDown
                                    className="size-4"
                                    aria-hidden="true"
                                />
                            </a>
                        </div>
                        <p className="inline-flex items-center gap-2 text-xs text-[#5b6c61] dark:text-[#acbdb0]">
                            <LockKeyhole
                                className="size-3.5"
                                aria-hidden="true"
                            />
                            Private workspace. Access for authorised users.
                        </p>
                    </div>

                    <div className="relative isolate pb-7 pl-4 sm:pl-7 lg:pl-0">
                        <div className="absolute -top-4 right-5 -bottom-0 left-0 -z-10 rounded-t-[7rem] rounded-b-3xl bg-[#e1e8d7] sm:right-8 dark:bg-[#243a2a]" />
                        <figure className="relative overflow-hidden rounded-t-[7rem] rounded-b-3xl bg-[#cbd4c6]">
                            <img
                                src="/home-workspace.jpg"
                                alt="A quiet modern office with glass meeting rooms and natural light"
                                width="1600"
                                height="1068"
                                fetchPriority="high"
                                className="h-[410px] w-full object-cover object-[60%_center] sm:h-[510px] lg:h-[580px]"
                            />
                            <div className="absolute inset-0 bg-linear-to-t from-[#102b20]/85 via-transparent to-transparent" />
                            <figcaption className="absolute right-7 bottom-8 left-7 flex flex-col gap-3 text-white sm:bottom-10">
                                <span className="text-[10px] font-semibold tracking-[0.22em] text-white/75 uppercase">
                                    Space to focus
                                </span>
                                <p className="max-w-xs font-serif text-3xl leading-tight sm:text-4xl">
                                    Less to keep in mind.
                                    <br />
                                    More room to do good.
                                </p>
                            </figcaption>
                        </figure>
                        <div className="absolute top-9 -left-2 flex max-w-[230px] items-center gap-3 rounded-2xl border border-white/60 bg-white/95 p-4 shadow-xl shadow-[#172b24]/10 sm:top-12 sm:-left-5 dark:border-white/10 dark:bg-[#20372a]/95">
                            <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-[#e8f3df] text-[#367348] dark:bg-[#c6ef94] dark:text-[#183e2c]">
                                <Check className="size-5" aria-hidden="true" />
                            </span>
                            <div className="flex flex-col gap-1">
                                <p className="text-sm font-semibold">
                                    One place. A clearer plan.
                                </p>
                                <p className="text-xs text-[#68756c] dark:text-[#acbdb0]">
                                    Cases · Reports · Hearings
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                <section
                    id="workspace"
                    className="scroll-mt-8 border-t border-[#183e2c]/10 bg-[#edf0e8] dark:border-white/10 dark:bg-[#17251c]"
                >
                    <div className="mx-auto flex max-w-7xl flex-col gap-10 px-6 py-14 sm:px-10 sm:py-20 lg:px-12">
                        <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                            <div className="flex flex-col gap-3">
                                <p className="text-xs font-semibold tracking-[0.18em] text-[#5b6c61] uppercase dark:text-[#acbdb0]">
                                    Built around your day
                                </p>
                                <h2 className="text-3xl font-medium tracking-tight sm:text-4xl">
                                    The details, brought together.
                                </h2>
                            </div>
                            <p className="max-w-xs text-sm leading-6 text-[#5b6c61] dark:text-[#acbdb0]">
                                From the first case note to the next court date,
                                keep your next step clear.
                            </p>
                        </div>
                        <div className="grid gap-8 md:grid-cols-3 md:gap-10">
                            {features.map(
                                ({
                                    number,
                                    icon: Icon,
                                    title,
                                    description,
                                }) => (
                                    <article
                                        key={number}
                                        className="flex flex-col gap-4 border-t border-[#183e2c]/20 pt-6 dark:border-white/15"
                                    >
                                        <div className="flex items-center justify-between">
                                            <Icon
                                                className="size-6 text-[#438453] dark:text-[#c6ef94]"
                                                strokeWidth={1.5}
                                                aria-hidden="true"
                                            />
                                            <span className="text-xs text-[#5b6c61] dark:text-[#acbdb0]">
                                                {number}
                                            </span>
                                        </div>
                                        <h3 className="text-xl font-medium tracking-tight">
                                            {title}
                                        </h3>
                                        <p className="text-sm leading-7 text-[#5b6c61] dark:text-[#acbdb0]">
                                            {description}
                                        </p>
                                    </article>
                                ),
                            )}
                        </div>
                    </div>
                </section>
            </main>

            <footer className="mx-auto flex max-w-7xl flex-col justify-between gap-4 px-6 py-7 text-xs text-[#5b6c61] sm:flex-row sm:items-center sm:px-10 lg:px-12 dark:text-[#acbdb0]">
                <p>Probation Tracker · Stay prepared. Stay focused.</p>
                <p>
                    Workspace photography via{' '}
                    <a
                        href="https://unsplash.com"
                        target="_blank"
                        rel="noopener noreferrer"
                        className="underline underline-offset-4 hover:text-[#438453] dark:hover:text-[#c6ef94]"
                    >
                        Unsplash
                    </a>
                </p>
            </footer>
        </div>
    );
}
