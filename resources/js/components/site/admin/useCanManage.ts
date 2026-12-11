import { useShared } from '@/composables/useShared';
import { computed } from 'vue';

/** Le personnel avec `cms.page.manage` (ou super-admin) peut modifier ; les autres consultent. */
export function useCanManage() {
    const { can, hasRole } = useShared();
    return computed(() => hasRole('super-admin') || can('cms.page.manage'));
}
