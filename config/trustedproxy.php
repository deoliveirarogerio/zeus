<?php

return [
    /*
    | Proxies confiáveis (lidos pelo middleware TrustProxies do Laravel).
    | Necessário quando o site fica atrás de um proxy que termina o HTTPS
    | (Cloudflare, balanceador, ngrok): sem isso o Laravel gera links http://.
    | Ex.: "127.0.0.1,::1" para o ngrok local ou "*" atrás de um balanceador.
    | Vazio = nenhum proxy confiável.
    */
    'proxies' => env('TRUSTED_PROXIES'),
];
