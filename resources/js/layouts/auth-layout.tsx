import AuthLayoutTemplate from '@/layouts/auth/auth-simple-layout';
import { useTranslations } from '@/lib/i18n';

export default function AuthLayout({
    title = '',
    description = '',
    children,
}: {
    title?: string;
    description?: string;
    children: React.ReactNode;
}) {
    const { __ } = useTranslations();

    return (
        <AuthLayoutTemplate title={__(title)} description={__(description)}>
            {children}
        </AuthLayoutTemplate>
    );
}
