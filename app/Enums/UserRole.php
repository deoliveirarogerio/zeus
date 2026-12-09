<?php

namespace App\Enums;

/**
 * Perfis do painel (seção 10.1).
 * - admin: tudo.
 * - editor: blog, páginas e downloads.
 * - commercial: orçamentos e produtos.
 */
enum UserRole: string
{
    case Admin = 'admin';
    case Editor = 'editor';
    case Commercial = 'commercial';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Editor => 'Editor',
            self::Commercial => 'Comercial',
        };
    }

    /**
     * Módulos do painel liberados para o perfil.
     *
     * @return list<AdminModule>
     */
    public function modules(): array
    {
        return match ($this) {
            self::Admin => AdminModule::cases(),
            self::Editor => [AdminModule::Blog, AdminModule::Pages, AdminModule::Downloads],
            self::Commercial => [AdminModule::Quotes, AdminModule::Products],
        };
    }

    public function canAccess(AdminModule $module): bool
    {
        return in_array($module, $this->modules(), true);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $role) => ['value' => $role->value, 'label' => $role->label()],
            self::cases(),
        );
    }
}
