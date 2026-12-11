<script lang="ts">
import { defineComponent, h, type PropType } from 'vue';

/**
 * Bloc de données structurées JSON-LD (schema.org). Le contenu est sérialisé
 * par nos soins (aucun HTML externe) ; « < » est échappé pour empêcher toute
 * fermeture prématurée de la balise script.
 */
export default defineComponent({
    name: 'JsonLd',
    props: { data: { type: Object as PropType<Record<string, unknown>>, required: true } },
    setup(props) {
        return () => h('script', { type: 'application/ld+json', innerHTML: JSON.stringify(props.data).replace(/</g, '\\u003c') });
    },
});
</script>
