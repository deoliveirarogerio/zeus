<?php

/*
|--------------------------------------------------------------------------
| Configurações do site Zeus Comandos / Shadow Sistemas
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
    'company_name' => env('SITE_COMPANY_NAME', 'Shadow Sistemas'),

];
