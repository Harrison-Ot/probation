import { Download } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';

interface InstallPromptEvent extends Event {
    prompt(): Promise<void>;
    userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }>;
}

export default function InstallApp() {
    const [prompt, setPrompt] = useState<InstallPromptEvent | null>(null);
    const [installed, setInstalled] = useState(false);
    const [showInstructions, setShowInstructions] = useState(false);
    const [installing, setInstalling] = useState(false);

    useEffect(() => {
        const displayMode = window.matchMedia('(display-mode: standalone)');
        const updateInstalled = () => {
            setInstalled(
                displayMode.matches ||
                    Boolean(
                        (navigator as Navigator & { standalone?: boolean })
                            .standalone,
                    ),
            );
        };
        const capturePrompt = (event: Event) => {
            event.preventDefault();
            setPrompt(event as InstallPromptEvent);
        };
        const handleInstalled = () => {
            setInstalled(true);
            setPrompt(null);
        };

        updateInstalled();
        displayMode.addEventListener('change', updateInstalled);
        window.addEventListener('beforeinstallprompt', capturePrompt);
        window.addEventListener('appinstalled', handleInstalled);

        return () => {
            displayMode.removeEventListener('change', updateInstalled);
            window.removeEventListener('beforeinstallprompt', capturePrompt);
            window.removeEventListener('appinstalled', handleInstalled);
        };
    }, []);

    async function install() {
        if (!prompt) {
            setShowInstructions((visible) => !visible);
            return;
        }

        setInstalling(true);
        try {
            await prompt.prompt();
            const choice = await prompt.userChoice;
            if (choice.outcome === 'accepted') {
                setInstalled(true);
            }
        } catch {
            setShowInstructions(true);
        } finally {
            setPrompt(null);
            setInstalling(false);
        }
    }

    if (installed) {
        return null;
    }

    return (
        <div className="flex max-w-xs flex-col gap-3">
            <Button
                type="button"
                onClick={() => void install()}
                disabled={installing}
                aria-expanded={showInstructions}
                aria-controls="install-instructions"
                className="min-h-12 bg-[#bce59c] text-[#14231d] hover:bg-[#d1efba]"
            >
                <Download aria-hidden="true" />
                {installing ? 'Installing…' : 'Install app'}
            </Button>
            {showInstructions && (
                <p
                    id="install-instructions"
                    role="status"
                    className="text-sm leading-6 text-[#d4e0d8]"
                >
                    On iPhone or iPad, open this page in Safari, tap Share, then
                    Add to Home Screen. In other browsers, look for Install app
                    in the browser menu. If unavailable, try Chrome or Edge.
                </p>
            )}
        </div>
    );
}
