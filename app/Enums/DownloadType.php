<?php

namespace App\Enums;

/**
 * Tipos de arquivo da área de downloads (seção 8). "Formulário" atende o relatório de defeitos do site anterior.
 */
enum DownloadType: string
{
    case Manual = 'manual';
    case Catalog = 'catalog';
    case Datasheet = 'datasheet';
    case Software = 'software';
    case Form = 'form';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::Catalog => 'Catálogo',
            self::Datasheet => 'Ficha técnica',
            self::Software => 'Software',
            self::Form => 'Formulário',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $type) => ['value' => $type->value, 'label' => $type->label()], self::cases());
    }
}
