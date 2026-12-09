/**
 * Itens do menu principal (PillNav, menu móvel e rodapé).
 * Caminhos fixos da seção 9; as páginas são criadas nas próximas etapas.
 */
export interface SiteNavItem {
    label: string;
    href: string;
    hasCategories?: boolean;
}

export const siteNav: SiteNavItem[] = [
    { label: 'Home', href: '/' },
    { label: 'A Empresa', href: '/a-empresa' },
    { label: 'Produtos', href: '/produtos', hasCategories: true },
    { label: 'Serviços', href: '/servicos' },
    { label: 'Conhecimento', href: '/blog' },
    { label: 'Downloads', href: '/downloads' },
    { label: 'Contato', href: '/contato' },
];

/** O item está ativo quando a URL atual é ele ou uma subpágina dele. */
export const isActivePath = (currentUrl: string, href: string): boolean => {
    const path = currentUrl.split('?')[0];
    return href === '/' ? path === '/' : path === href || path.startsWith(`${href}/`);
};
