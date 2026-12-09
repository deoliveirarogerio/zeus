import type { NavItem } from '@/types';
import {
    Download,
    FileText,
    FolderTree,
    House,
    Images,
    LayoutDashboard,
    MessageSquareQuote,
    Newspaper,
    Package,
    Settings,
    Users,
} from 'lucide-vue-next';

/**
 * Menu do painel. Um item só aparece quando a rota existe (módulo já implementado)
 * e o perfil do usuário tem acesso ao módulo.
 */
export const adminNav: NavItem[] = [
    { title: 'Painel', routeName: 'admin.dashboard', icon: LayoutDashboard },
    { title: 'Orçamentos', routeName: 'admin.quote-requests.index', icon: MessageSquareQuote, module: 'quotes' },
    { title: 'Produtos', routeName: 'admin.products.index', icon: Package, module: 'products' },
    { title: 'Categorias', routeName: 'admin.product-categories.index', icon: FolderTree, module: 'products' },
    { title: 'Página inicial', routeName: 'admin.home.edit', icon: House, module: 'pages' },
    { title: 'Slides', routeName: 'admin.slides.index', icon: Images, module: 'slides' },
    { title: 'Blog', routeName: 'admin.posts.index', icon: Newspaper, module: 'blog' },
    { title: 'Downloads', routeName: 'admin.downloads.index', icon: Download, module: 'downloads' },
    { title: 'Páginas', routeName: 'admin.pages.index', icon: FileText, module: 'pages' },
    { title: 'Usuários', routeName: 'admin.users.index', icon: Users, module: 'users' },
    { title: 'Configurações', routeName: 'admin.settings.edit', icon: Settings, module: 'settings' },
];
