import { router } from '@inertiajs/react';
import { useEffect } from 'react';

/**
 * Reloads a page's data when someone comes back to it with the Back button or from another tab.
 * A timer would keep an unattended computer signed in, because every request counts as activity.
 */
export function useRefreshOnReturn() {
    useEffect(() => {
        const stopListening = router.on('navigate', ({ detail }) => {
            if (detail.type === 'history') {
                router.reload();
            }
        });
        const refreshIfVisible = () => {
            if (document.visibilityState === 'visible') {
                router.reload();
            }
        };

        document.addEventListener('visibilitychange', refreshIfVisible);

        return () => {
            stopListening();
            document.removeEventListener('visibilitychange', refreshIfVisible);
        };
    }, []);
}
