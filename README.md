# Zeus Comandos / Shadow Sistemas

Site institucional, catálogo de produtos **somente para orçamento**, blog e painel administrativo.

A fonte da verdade do projeto é [INSTRUCOES-DESENVOLVIMENTO-ZEUS.md](INSTRUCOES-DESENVOLVIMENTO-ZEUS.md). Leia antes de qualquer alteração.

## Stack

Laravel 12 (PHP 8.3+) · Inertia.js 2 · Vue 3 (`<script setup>`) · Tailwind CSS 3 · Vite · MySQL 8 · Inertia SSR (Node) · Pest.

## Ambiente local (Laragon / Windows)

Requisitos: PHP 8.3+ com `gd`, `intl`, `zip`, `pdo_mysql`, `fileinfo`, `mbstring`, `openssl`; Composer 2; Node 22; MySQL 8.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# crie o banco `zeus` (utf8mb4) e ajuste DB_* no .env
php artisan migrate --seed
php artisan storage:link
composer dev          # servidor, fila, logs e Vite juntos
```

## Comandos úteis

| Comando | O que faz |
|---|---|
| `php artisan test` | Testes Pest (SQLite em memória) |
| `vendor/bin/pint` | Formata o PHP |
| `npm run lint` / `npm run format` | ESLint e Prettier no front |
| `npm run type-check` | Checagem de tipos (vue-tsc) |
| `npm run build` | Build de produção (cliente + SSR) |
| `php artisan inertia:start-ssr` | Sobe o servidor SSR (produção) |

Antes de cada entrega: `vendor/bin/pint`, `php artisan test` e `npm run build`.

## SSR

O build gera `bootstrap/ssr/ssr.js`. Em produção mantenha `php artisan inertia:start-ssr` rodando sob supervisor. O painel (`/admin`) é renderizado só no cliente; o SSR atende as páginas públicas.
