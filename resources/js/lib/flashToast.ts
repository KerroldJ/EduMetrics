import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import type { FlashToast } from '@/types/ui';

let initialNoticeHandled = false;

export function showInitialNotice(notice: string | null | undefined): void {
    if (initialNoticeHandled) {
        return;
    }

    initialNoticeHandled = true;

    if (typeof notice === 'string' && notice.length > 0) {
        toast.success(notice);
    }
}

export function initializeFlashToast(): void {
    router.on('flash', (event) => {
        const flash = (event as CustomEvent).detail?.flash;
        const data = flash?.toast as FlashToast | undefined;

        if (!data) {
            return;
        }

        toast[data.type](data.message);
    });

    router.on('success', (event) => {
        initialNoticeHandled = true;

        const notice = event.detail.page.props.notice;

        if (typeof notice === 'string' && notice.length > 0) {
            toast.success(notice);
        }
    });
}
