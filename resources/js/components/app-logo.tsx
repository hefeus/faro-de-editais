import AppLogoIcon from '@/components/app-logo-icon';

export default function AppLogo() {
    return (
        <span className="flex items-center gap-2">
            <AppLogoIcon className="size-8 text-primary" />
            <span className="text-lg font-semibold tracking-tight">
                Radar<span className="text-primary">Licitações</span>
            </span>
        </span>
    );
}
