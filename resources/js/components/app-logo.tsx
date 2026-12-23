import AppLogoIcon from '@/components/app-logo-icon';

export default function AppLogo() {
    return (
        <span className="flex items-center gap-2">
            <AppLogoIcon className="size-8" />
            <span className="font-display text-lg font-semibold tracking-tight">
                Faro <span className="opacity-70">de Editais</span>
            </span>
        </span>
    );
}
