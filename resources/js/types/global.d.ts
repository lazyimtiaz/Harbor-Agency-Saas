import type { Auth } from '@/types/auth';
import type { Team } from '@/types/teams';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            currentTeam: Team | null;
            teams: Team[];
            toast: { type: 'success' | 'info' | 'warning' | 'error'; message: string } | null;
            notifications: { id: string; title: string; body: string; createdAt: string | null }[];
            [key: string]: unknown;
        };
    }
}
