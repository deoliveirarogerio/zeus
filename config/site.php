<?php

/*
|--------------------------------------------------------------------------
| Configurações do site Zeus Comandos
|--------------------------------------------------------------------------
|
| Valores vindos do .env (seção 3.1 de INSTRUCOES-DESENVOLVIMENTO-ZEUS.md).
| Dados editáveis pelo cliente (contatos, redes, textos) ficam na tabela
| `settings` e são gerenciados pelo painel; aqui ficam apenas os padrões
| técnicos e de infraestrutura.
|
*/

return [

    // E-mail que recebe os novos pedidos de orçamento.
    'quote_notify_to' => env('QUOTE_NOTIFY_TO'),

    // Número do WhatsApp (somente dígitos, com DDI e DDD).
    'whatsapp_number' => preg_replace('/\D/', '', (string) env('WHATSAPP_NUMBER', '')),

    // Nome jurídico/comercial exibido na TopBar e nos dados estruturados.
    'company_name' => env('SITE_COMPANY_NAME', 'Zeus Comandos'),

    // Disco das imagens públicas (produtos, categorias). Em produção pode ser s3/r2.
    'media_disk' => env('SITE_MEDIA_DISK', 'public'),

    // Disco dos arquivos da área de downloads (entregues por rota, com contador).
    'downloads_disk' => env('SITE_DOWNLOADS_DISK', 'local'),

];
