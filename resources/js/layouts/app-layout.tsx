import { Link, usePage } from '@inertiajs/react';
import {
    LayoutDashboard,
    FolderOpen,
    Settings,
    LogOut,
    Menu,
    Bell,
    CalendarDays,
    ShieldCheck,
    X,
} from 'lucide-react';
import { useState } from 'react';
import { dashboard, logout, calendar } from '@/routes';
import { index as casesIndex } from '@/routes/cases';
import { index as notificationsIndex } from '@/routes/notifications';
import { edit as profileEdit } from '@/routes/profile';
import type { AppLayoutProps } from '@/types';
import { useFlashToast } from '@/hooks/use-flash-toast';

export default function AppLayout({ children }: AppLayoutProps) {
    const page = usePage();
    const { auth } = page.props;
    const [open, setOpen] = useState(false);
    useFlashToast();
    const navigation = [
        { label: 'Overview', href: dashboard(), icon: LayoutDashboard },
        { label: 'Case register', href: casesIndex(), icon: FolderOpen },
        { label: 'Calendar', href: calendar(), icon: CalendarDays },
        { label: 'Notifications', href: notificationsIndex(), icon: Bell },
        { label: 'Settings', href: profileEdit(), icon: Settings },
    ];
    return (
        <div className="min-h-dvh bg-[#020202] p-2 text-foreground lg:p-4">
            <a
                href="#main-content"
                className="sr-only focus:not-sr-only focus:bg-primary focus:p-4"
            >
                Skip to content
            </a>
            <header className="flex items-center justify-between p-4 text-white lg:hidden">
                <span className="font-semibold">
                    Probation<span className="text-[#31c66b]">.</span>
                </span>
                <button
                    aria-label={open ? 'Close navigation' : 'Open navigation'}
                    aria-expanded={open}
                    onClick={() => setOpen(!open)}
                >
                    {open ? <X /> : <Menu />}
                </button>
            </header>
            <div className="mx-auto flex max-w-[1800px] gap-4">
                <aside
                    className={`${open ? 'flex' : 'hidden'} fixed inset-x-2 top-20 z-40 flex-col rounded-3xl bg-[#020202] p-6 text-white lg:sticky lg:top-4 lg:flex lg:h-[calc(100dvh-2rem)] lg:w-60 lg:shrink-0`}
                >
                    <Link
                        href={dashboard()}
                        className="mb-12 flex items-center gap-3 text-xl font-semibold"
                    >
                        <span className="flex size-10 items-center justify-center rounded-xl bg-[#31c66b] text-black">
                            <ShieldCheck size={24} />
                        </span>
                        Probation<span className="-ml-2 text-[#31c66b]">.</span>
                    </Link>
                    <p className="mb-4 px-3 text-[10px] tracking-[0.2em] text-white/45">
                        YOUR WORKSPACE
                    </p>
                    <nav
                        aria-label="Main navigation"
                        className="flex flex-col gap-2"
                    >
                        {navigation.map((item) => (
                            <Link
                                key={item.label}
                                href={item.href}
                                onClick={() => setOpen(false)}
                                className={`flex items-center gap-3 rounded-xl px-4 py-3 text-sm ${page.url.split('?')[0] === item.href.url || (item.href.url !== '/dashboard' && page.url.startsWith(item.href.url)) ? 'bg-[#31c66b] font-semibold text-black' : 'text-white/70 hover:bg-white/10'}`}
                            >
                                <item.icon size={18} />
                                {item.label}
                            </Link>
                        ))}
                    </nav>
                    <div className="mt-auto pt-10">
                        <div className="rounded-2xl border border-white/10 p-4">
                            <ShieldCheck
                                className="mb-3 text-[#31c66b]"
                                size={24}
                            />
                            <p className="text-sm font-medium">
                                A little clarity. Every day.
                            </p>
                            <p className="mt-2 text-xs leading-relaxed text-white/50">
                                Keep preparation and court dates in view.
                            </p>
                        </div>
                        <div className="mt-6 flex items-center gap-3">
                            <span className="flex size-10 items-center justify-center rounded-full bg-white/10 text-sm">
                                {auth.user.name.slice(0, 1)}
                            </span>
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm">
                                    {auth.user.name}
                                </p>
                                <p className="text-xs text-white/45">
                                    Private workspace
                                </p>
                            </div>
                            <Link
                                href={logout()}
                                as="button"
                                aria-label="Sign out"
                            >
                                <LogOut size={18} />
                            </Link>
                        </div>
                    </div>
                </aside>
                <div className="min-w-0 flex-1 rounded-[28px] bg-background lg:min-h-[calc(100dvh-2rem)]">
                    <div className="flex items-center justify-between border-b border-border/60 px-5 py-4 text-xs text-muted-foreground sm:px-8">
                        <span className="flex items-center gap-2">
                            <span className="size-1.5 rounded-full bg-primary" />{' '}
                            Personal workspace
                        </span>
                        <span>
                            {new Date().toLocaleDateString('en-KE', {
                                timeZone: 'Africa/Nairobi',
                                weekday: 'short',
                                day: 'numeric',
                                month: 'long',
                                year: 'numeric',
                            })}
                        </span>
                    </div>
                    <main id="main-content" className="p-5 sm:p-8 lg:p-10">
                        {children}
                    </main>
                </div>
            </div>
        </div>
    );
}
