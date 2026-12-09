import elevadores192 from '../../images/demo/hall-de-elevadores-192.webp';
import painel320 from '../../images/demo/painel-de-comando-320.webp';
import predios1280 from '../../images/demo/predios-1280.webp';
import predios1920 from '../../images/demo/predios-1920.webp';
import tecnico1200 from '../../images/empresa/tecnico-testando-placa-1200.webp';
import tecnico1536 from '../../images/empresa/tecnico-testando-placa-1536.webp';
import tecnico800 from '../../images/empresa/tecnico-testando-placa-800.webp';

/**
 * Fotos fixas do site (enviadas pelo cliente), em WebP com vários tamanhos.
 * Originais em resources/images. São as fotos padrão: aparecem enquanto o painel
 * (Página inicial; páginas na Etapa 8) não tiver uma imagem própria para o lugar.
 */
export interface SitePhoto {
    src: string;
    srcset: string;
    alt: string;
    width: number;
    height: number;
}

/** Imagem enviada pelo painel (WebP em vários tamanhos). */
export interface ContentImage {
    src: string;
    srcset: string;
    alt: string;
}

/** Bloco "A Empresa" (home e página A Empresa). */
export const companyPhoto: SitePhoto = {
    src: tecnico1200,
    srcset: `${tecnico800} 800w, ${tecnico1200} 1200w, ${tecnico1536} 1536w`,
    alt: 'Técnico da Zeus Comandos testando uma placa eletrônica de elevador na bancada do laboratório',
    width: 1536,
    height: 1024,
};

/**
 * Faixa escura "Zeus VVVF" da home. Fotos de DEMONSTRAÇÃO (Unsplash, licença livre; origem no
 * roteiro, seção 20): trocar pelas fotos reais do cliente quando chegarem.
 */
export const darkBannerPhotos: { background: SitePhoto; thumbs: SitePhoto[] } = {
    background: {
        src: predios1920,
        srcset: `${predios1280} 1280w, ${predios1920} 1920w`,
        alt: '',
        width: 1920,
        height: 860,
    },
    thumbs: [
        { src: painel320, srcset: `${painel320} 320w`, alt: 'Painel de comando elétrico com módulos e fiação', width: 320, height: 192 },
        { src: elevadores192, srcset: `${elevadores192} 192w`, alt: 'Hall de elevadores de um edifício', width: 192, height: 192 },
    ],
};
