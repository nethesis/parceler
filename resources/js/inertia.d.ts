import '@inertiajs/core';

import type { Toast } from '@/components/shell/ToastNotifications.vue';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            auth: { user: { name: string; email: string } | null };
        };
        flashDataType: { toast?: Toast };
    }
}
