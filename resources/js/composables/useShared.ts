import type { SharedProps } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/** Accès typé aux propriétés partagées par HandleInertiaRequests. */
export function useShared() {
    const page = usePage<SharedProps>();
    const user = computed(() => page.props.auth.user);

    return {
        page,
        user,
        site: computed(() => page.props.site),
        flash: computed(() => page.props.flash),
        modules: computed(() => page.props.modules),
        can: (permission: string) => user.value?.permissions.includes(permission) ?? false,
        hasRole: (role: string) => user.value?.roles.includes(role) ?? false,
    };
}
