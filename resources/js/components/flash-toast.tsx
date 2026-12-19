import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import { toast } from 'sonner';
import type { FlashToast } from '@/types/ui';

export function FlashToastListener() {
    const shared = usePage().props.toast as FlashToast | null | undefined;

    useEffect(() => {
        if (!shared?.message) {
            return;
        }

        toast[shared.type](shared.message);
    }, [shared]);

    return null;
}
