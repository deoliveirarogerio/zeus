<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * Captcha Cloudflare Turnstile. Só é usado quando há chave configurada no servidor.
 * O script externo é carregado apenas nesta página, sob demanda.
 */
const props = defineProps<{ siteKey: string }>();
const token = defineModel<string>({ required: true });

interface TurnstileApi {
    render: (el: HTMLElement, options: Record<string, unknown>) => string;
    reset: (id?: string) => void;
    remove: (id: string) => void;
}

const container = ref<HTMLElement | null>(null);
let widgetId: string | null = null;

const SCRIPT_ID = 'cf-turnstile-script';

const loadScript = () =>
    new Promise<void>((resolve, reject) => {
        if ((window as unknown as { turnstile?: TurnstileApi }).turnstile) return resolve();
        const existing = document.getElementById(SCRIPT_ID);
        if (existing) {
            existing.addEventListener('load', () => resolve());
            return;
        }
        const script = document.createElement('script');
        script.id = SCRIPT_ID;
        script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
        script.async = true;
        script.onload = () => resolve();
        script.onerror = () => reject(new Error('Turnstile indisponível'));
        document.head.appendChild(script);
    });

onMounted(async () => {
    await loadScript();
    const api = (window as unknown as { turnstile: TurnstileApi }).turnstile;
    if (!container.value) return;
    widgetId = api.render(container.value, {
        sitekey: props.siteKey,
        language: 'pt-br',
        callback: (value: string) => (token.value = value),
        'expired-callback': () => (token.value = ''),
        'error-callback': () => (token.value = ''),
    });
});

onBeforeUnmount(() => {
    const api = (window as unknown as { turnstile?: TurnstileApi }).turnstile;
    if (api && widgetId) api.remove(widgetId);
});

/** Gera um novo desafio (o token só vale para um envio). */
const reset = () => {
    const api = (window as unknown as { turnstile?: TurnstileApi }).turnstile;
    token.value = '';
    if (api && widgetId) api.reset(widgetId);
};

defineExpose({ reset });
</script>

<template>
    <div ref="container" />
</template>
