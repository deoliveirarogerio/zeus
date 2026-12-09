/** Mantém só os dígitos. */
export const digits = (value: string | null | undefined): string => (value ?? '').replace(/\D/g, '');

/** Link `tel:` a partir de um telefone brasileiro exibido, ex.: "(11) 2143-8136" -> "tel:+551121438136". */
export const telHref = (phone: string): string => {
    const d = digits(phone);
    return `tel:+${d.startsWith('55') ? d : `55${d}`}`;
};

/** Formata um WhatsApp em dígitos (com DDI 55) para exibição: "5511994755415" -> "(11) 99475-5415". */
export const formatWhatsapp = (value: string | null | undefined): string => {
    const d = digits(value).replace(/^55/, '');
    if (d.length === 11) return `(${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7)}`;
    if (d.length === 10) return `(${d.slice(0, 2)}) ${d.slice(2, 6)}-${d.slice(6)}`;
    return d;
};

/** Link do WhatsApp com mensagem opcional. */
export const whatsappHref = (number: string | null | undefined, message?: string): string | null => {
    const d = digits(number);
    if (!d) return null;
    return `https://wa.me/${d}${message ? `?text=${encodeURIComponent(message)}` : ''}`;
};

/** Tamanho de arquivo legível em pt-BR: 1536 -> "2 KB", 2621440 -> "2,5 MB". */
export const formatBytes = (bytes: number | null | undefined): string => {
    if (!bytes) return '';
    if (bytes >= 1048576) return `${(bytes / 1048576).toFixed(1).replace('.', ',')} MB`;
    return `${Math.max(1, Math.round(bytes / 1024))} KB`;
};

/** Máscara de telefone brasileiro enquanto digita: (11) 2143-8136 ou (11) 99475-5415. */
export const maskPhone = (value: string): string => {
    const d = digits(value).slice(0, 11);
    if (d.length <= 2) return d.length ? `(${d}` : '';
    if (d.length <= 6) return `(${d.slice(0, 2)}) ${d.slice(2)}`;
    if (d.length <= 10) return `(${d.slice(0, 2)}) ${d.slice(2, 6)}-${d.slice(6)}`;
    return `(${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7)}`;
};

/** Máscara de CPF (até 11 dígitos) ou CNPJ (12 a 14 dígitos). */
export const maskDocument = (value: string): string => {
    const d = digits(value).slice(0, 14);
    if (d.length <= 11) {
        return d
            .replace(/^(\d{3})(\d)/, '$1.$2')
            .replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3')
            .replace(/\.(\d{3})(\d{1,2})$/, '.$1-$2');
    }
    return d
        .replace(/^(\d{2})(\d)/, '$1.$2')
        .replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3')
        .replace(/\.(\d{3})(\d)/, '.$1/$2')
        .replace(/(\d{4})(\d{1,2})$/, '$1-$2');
};
