import { formatWhatsapp, whatsappHref } from '@/lib/format';
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/** Nome legível de cada rede social (rótulos acessíveis). */
export const socialLabels = {
    facebook: 'Facebook',
    instagram: 'Instagram',
    linkedin: 'LinkedIn',
    youtube: 'YouTube',
    x: 'X (Twitter)',
} as const;

/** Dados do site (configurações do painel) e atalhos derivados. */
export function useSite() {
    const page = usePage<SharedData>();
    const site = computed(() => page.props.site);

    const whatsappDisplay = computed(() => formatWhatsapp(site.value.contact.whatsapp));
    const whatsappLink = (message?: string) => whatsappHref(site.value.contact.whatsapp, message);

    const fullAddress = computed(() => {
        const a = site.value.address;
        const cityLine = [a.city, a.state].filter(Boolean).join('/');
        return [a.street, a.district, cityLine, a.zip ? `CEP ${a.zip}` : null].filter(Boolean).join(' — ');
    });

    const socials = computed(() =>
        (['facebook', 'instagram', 'linkedin', 'youtube', 'x'] as const)
            .map((network) => ({ network, url: site.value.social[network] }))
            .filter((s): s is { network: (typeof s)['network']; url: string } => Boolean(s.url)),
    );

    return { site, whatsappDisplay, whatsappLink, fullAddress, socials };
}
