<?php

namespace App\Enums;

/**
 * Situação do pedido de orçamento (seção 10.2): new → in_analysis → sent → negotiating → won/lost.
 * O painel permite qualquer troca (para corrigir enganos); o fluxo acima é o esperado.
 */
enum QuoteStatus: string
{
    case New = 'new';
    case InAnalysis = 'in_analysis';
    case Sent = 'sent';
    case Negotiating = 'negotiating';
    case Won = 'won';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Novo',
            self::InAnalysis => 'Em análise',
            self::Sent => 'Proposta enviada',
            self::Negotiating => 'Em negociação',
            self::Won => 'Ganho',
            self::Lost => 'Perdido',
        };
    }

    /** Ainda precisa de ação do comercial. */
    public function isOpen(): bool
    {
        return ! in_array($this, [self::Won, self::Lost], true);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
