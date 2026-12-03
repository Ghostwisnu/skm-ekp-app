import { createInertiaApp } from '@inertiajs/react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import SettingsLayout from '@/layouts/settings/layout';
import type { BreadcrumbItem } from '@/types';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

type PageComponent = {
    default: React.ComponentType<any>;
    layout?: React.ComponentType<{ children?: React.ReactNode; breadcrumbs?: BreadcrumbItem[] }> | { breadcrumbs?: BreadcrumbItem[] };
};

// Inertia 3.x+ uses import.meta.glob for page resolution
const pages = import.meta.glob<{ default: React.ComponentType<any>; layout?: PageComponent['layout'] }>(
    './pages/**/*.tsx',
    { eager: true }
);

// Compound layout wrapper for settings pages
const SettingsWithAppLayout = ({ children }: { children?: React.ReactNode }) => (
    <AppLayout>
        <SettingsLayout>{children}</SettingsLayout>
    </AppLayout>
);

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: async (name) => {
        // Note: The key in the pages object includes the quotes as part of the string
        const page = pages[`"./pages/${name}.tsx"`];
        if (!page) {
            throw new Error(`Page not found: ${name}`);
        }
        const pageComponent = page as PageComponent;

        let layout: React.ComponentType<{ children?: React.ReactNode; breadcrumbs?: BreadcrumbItem[] }> = AppLayout;

        if (pageComponent.layout) {
            const pageLayout = pageComponent.layout;
            if (typeof pageLayout === 'object' && pageLayout.breadcrumbs) {
                // Handle layout as object with breadcrumbs property
                const breadcrumbsFromPage = pageLayout.breadcrumbs;
                const OriginalLayout = AppLayout;
                layout = function PageWithBreadcrumbs({ children }: { children?: React.ReactNode }) {
                    return <OriginalLayout breadcrumbs={breadcrumbsFromPage}>{children}</OriginalLayout>;
                };
            } else if (typeof pageLayout === 'function') {
                layout = pageLayout as React.ComponentType<{ children?: React.ReactNode; breadcrumbs?: BreadcrumbItem[] }>;
            }
        }

        switch (true) {
            case name === 'welcome':
                return { component: pageComponent.default };
            case name.startsWith('auth/'):
                return { component: pageComponent.default, layout: AuthLayout };
            case name.startsWith('settings/'):
                return { component: pageComponent.default, layout: SettingsWithAppLayout };
            default:
                return { component: pageComponent.default, layout };
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on load...
initializeTheme();
