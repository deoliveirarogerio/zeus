<script setup lang="ts">
import { Check, Facebook, Link2, Linkedin, Mail, MessageCircle, Send, Share2, Twitter } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

/**
 * Compartilhamento do artigo (seção 10.4): redes com UTM, copiar link e, no celular,
 * a folha de compartilhamento do sistema (Web Share API) quando disponível.
 */
const props = defineProps<{ url: string; title: string }>();

const withUtm = (source: string) => {
    const url = new URL(props.url);
    url.searchParams.set('utm_source', source);
    url.searchParams.set('utm_medium', 'social');
    return url.toString();
};

const e = encodeURIComponent;

const networks = computed(() => [
    { name: 'WhatsApp', icon: MessageCircle, href: `https://wa.me/?text=${e(`${props.title} ${withUtm('whatsapp')}`)}` },
    { name: 'Facebook', icon: Facebook, href: `https://www.facebook.com/sharer/sharer.php?u=${e(withUtm('facebook'))}` },
    { name: 'X (Twitter)', icon: Twitter, href: `https://twitter.com/intent/tweet?url=${e(withUtm('twitter'))}&text=${e(props.title)}` },
    { name: 'LinkedIn', icon: Linkedin, href: `https://www.linkedin.com/sharing/share-offsite/?url=${e(withUtm('linkedin'))}` },
    { name: 'Telegram', icon: Send, href: `https://t.me/share/url?url=${e(withUtm('telegram'))}&text=${e(props.title)}` },
    { name: 'E-mail', icon: Mail, href: `mailto:?subject=${e(props.title)}&body=${e(withUtm('email'))}` },
]);

const canNativeShare = ref(false);
const copied = ref(false);

onMounted(() => (canNativeShare.value = typeof navigator !== 'undefined' && 'share' in navigator));

const nativeShare = async () => {
    try {
        await navigator.share({ title: props.title, url: withUtm('native') });
    } catch {
        // Usuário cancelou a folha de compartilhamento.
    }
};

const copy = async () => {
    try {
        await navigator.clipboard.writeText(props.url);
        copied.value = true;
        setTimeout(() => (copied.value = false), 2500);
    } catch {
        window.prompt('Copie o link do artigo:', props.url);
    }
};

const button = 'grid size-11 place-items-center border border-slate-200 text-ink hover:border-brand-dark hover:text-brand-dark';
</script>

<template>
    <div class="flex flex-wrap items-center gap-2">
        <p class="mr-1 text-sm font-bold">Compartilhe:</p>
        <button v-if="canNativeShare" type="button" :class="button" aria-label="Compartilhar" @click="nativeShare">
            <Share2 class="size-5" :stroke-width="1.75" />
        </button>
        <a
            v-for="network in networks"
            :key="network.name"
            :href="network.href"
            target="_blank"
            rel="noopener noreferrer"
            :class="button"
            :aria-label="`Compartilhar no ${network.name} (abre em nova janela)`"
        >
            <component :is="network.icon" class="size-5" :stroke-width="1.75" />
        </a>
        <button type="button" :class="button" :aria-label="copied ? 'Link copiado' : 'Copiar link'" @click="copy">
            <Check v-if="copied" class="size-5 text-emerald-700" :stroke-width="2" />
            <Link2 v-else class="size-5" :stroke-width="1.75" />
        </button>
        <span class="sr-only" aria-live="polite">{{ copied ? 'Link copiado.' : '' }}</span>
    </div>
</template>
