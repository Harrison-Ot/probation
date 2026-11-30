import { Link } from '@inertiajs/react';
import { CalendarCheck2, ShieldCheck, Check } from 'lucide-react';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';
export default function AuthSplitLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <main className="flex min-h-dvh items-center justify-center bg-[#e9eee9] p-4 sm:p-8">
            <div className="grid w-full max-w-6xl overflow-hidden rounded-[30px] bg-card shadow-xl lg:min-h-[720px] lg:grid-cols-2">
                <section className="flex flex-col p-7 sm:p-14 lg:p-16">
                    <Link
                        href={home()}
                        className="mb-16 flex items-center gap-2 text-lg font-semibold"
                    >
                        <ShieldCheck className="text-primary" />
                        Probation.
                    </Link>
                    <div className="my-auto">
                        <p className="mb-4 text-xs font-semibold tracking-[0.15em] text-muted-foreground">
                            YOUR PRIVATE WORKSPACE
                        </p>
                        <h1 className="mb-3 text-4xl font-semibold tracking-tight">
                            {title}
                        </h1>
                        <p className="mb-9 max-w-sm text-sm leading-relaxed text-muted-foreground">
                            {description}
                        </p>
                        {children}
                    </div>
                    <p className="mt-12 flex items-center gap-2 text-xs text-muted-foreground">
                        <ShieldCheck size={15} />
                        Protected access. Peace of mind.
                    </p>
                </section>
                <section
                    aria-hidden="true"
                    className="relative m-3 hidden flex-col justify-between overflow-hidden rounded-[24px] bg-[#31c66b] p-12 text-[#020202] lg:flex"
                >
                    <div className="absolute -top-24 -right-24 size-96 rounded-full border-[50px] border-black/5" />
                    <div className="relative">
                        <p className="text-xs font-semibold tracking-[0.2em]">
                            A CLEARER DAY STARTS HERE
                        </p>
                        <h2 className="mt-6 text-5xl leading-[1.1] font-semibold tracking-tight">
                            Every case.
                            <br />
                            Every deadline.
                            <br />
                            In view.
                        </h2>
                    </div>
                    <div className="relative mx-auto my-10 w-full max-w-xs -rotate-6 rounded-3xl bg-white p-6 shadow-2xl">
                        <div className="flex items-center justify-between border-b pb-4">
                            <span className="font-semibold">
                                Your next steps
                            </span>
                            <CalendarCheck2 />
                        </div>
                        {[
                            'Prepare with confidence',
                            'Keep court dates in sight',
                            'Stay one step ahead',
                        ].map((text, index) => (
                            <div
                                key={text}
                                className="mt-5 flex items-center gap-3 text-sm"
                            >
                                <span
                                    className={`flex size-7 items-center justify-center rounded-full ${index === 0 ? 'bg-[#31c66b]' : 'bg-[#eff7f0]'}`}
                                >
                                    <Check size={14} />
                                </span>
                                {text}
                            </div>
                        ))}
                    </div>
                    <p className="relative max-w-xs text-sm leading-relaxed text-black/70">
                        A calm space to organize your work and focus on what
                        comes next.
                    </p>
                </section>
            </div>
        </main>
    );
}
