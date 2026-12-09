<?php

namespace App\Enums;

/**
 * Situação do artigo. "Agendado" vira visível sozinho quando chega a data de publicação
 * (a consulta do site compara `published_at` com a hora atual; não depende de tarefa agendada).
 */
enum PostStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho',
            self::Scheduled => 'Agendado',
            self::Published => 'Publicado',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
