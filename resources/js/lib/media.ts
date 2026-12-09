import tecnico1200 from '../../images/empresa/tecnico-testando-placa-1200.webp';
import tecnico1536 from '../../images/empresa/tecnico-testando-placa-1536.webp';
import tecnico800 from '../../images/empresa/tecnico-testando-placa-800.webp';

/**
 * Fotos fixas do site (enviadas pelo cliente), em WebP com vários tamanhos.
 * Originais em resources/images; quando as páginas forem editáveis no painel (Etapa 8),
 * estas fotos viram o valor inicial do cadastro.
 */
export interface SitePhoto {
    src: string;
    srcset: string;
    alt: string;
    width: number;
    height: number;
}

/** Bloco "A Empresa" (home e página A Empresa). */
export const companyPhoto: SitePhoto = {
    src: tecnico1200,
    srcset: `${tecnico800} 800w, ${tecnico1200} 1200w, ${tecnico1536} 1536w`,
    alt: 'Técnico da Zeus Comandos testando uma placa eletrônica de elevador na bancada do laboratório',
    width: 1536,
    height: 1024,
};
