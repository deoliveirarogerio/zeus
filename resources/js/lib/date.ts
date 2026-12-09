const formatter = new Intl.DateTimeFormat('pt-BR', { day: '2-digit', month: 'short', year: 'numeric', timeZone: 'America/Sao_Paulo' });

/** "2026-12-07" -> "07 de dez. de 2026" (data local de São Paulo, igual no SSR e no navegador). */
export function formatDate(value: string | null | undefined): string {
    if (!value) return '';
    const date = value.length === 10 ? new Date(`${value}T12:00:00-03:00`) : new Date(value);
    return formatter.format(date);
}
