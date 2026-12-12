<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { locale, tr } from '@/lib/i18n';
import { request } from '@/lib/session';
import LanguagePicker from '@/components/LanguagePicker.vue';

type BlockType = 'hero' | 'bio' | 'events' | 'merch' | 'cta';
type Block = { kind: BlockType; order: number; text?: string; color?: string; hidden?: boolean };

const blocks = ref<Block[]>([
  { kind: 'hero', order: 0 },
  { kind: 'bio', order: 1, text: 'Independent artist creating stories through sound.' },
  { kind: 'events', order: 2 },
  { kind: 'merch', order: 3 },
  { kind: 'cta', order: 4, text: 'Follow', color: '#1a1a1a' },
]);

const busy = ref(false), saved = ref(false);

function reorder(from: number, to: number) {
  const [item] = blocks.value.splice(from, 1);
  blocks.value.splice(to, 0, item);
  blocks.value.forEach((b, i) => b.order = i);
}

async function save() {
  busy.value = true;
  try {
    await request('/api/v1/artist/site', 'POST', { blocks: blocks.value });
    saved.value = true;
    setTimeout(() => saved.value = false, 2000);
  } finally {
    busy.value = false;
  }
}

onMounted(async () => {
  try {
    const site = await request<{ blocks: Block[] }>('/api/v1/artist/site');
    if (site.blocks?.length) blocks.value = site.blocks;
  } catch {}
});
</script>

<template>
  <main class="workspace">
    <aside>
      <a class="brand" href="/">sleeve<span>.</span></a>
      <div class="rail-label">{{ tr('BUILDER', 'CONSTRUCTOR', 'CONSTRUCTOR', 'CONSTRUCTEUR') }}</div>
      <a href="/workspace">◉ &nbsp; Studio</a>
      <a href="/workspace/site" class="active">◉ &nbsp; {{ tr('Site', 'Site', 'Sitio', 'Site') }}</a>
      <a href="/account">◎ &nbsp; Account</a>
    </aside>
    <div class="main">
      <header>
        <div class="top">
          <div class="eyebrow">{{ tr('SITE BUILDER', 'CONSTRUCTOR DE SITE', 'CONSTRUCTOR DE SITIO', 'CONSTRUCTEUR DE SITE') }}</div>
          <LanguagePicker />
        </div>
        <h1>{{ tr('Build your', 'Construiește-ți', 'Construye tu', 'Construisez votre') }} <em>{{ tr('artist page.', 'pagină de artist.', 'página de artista.', "page d'artiste.") }}</em></h1>
      </header>
      <div v-if="saved" role="status" class="notice">{{ tr('Site saved.', 'Site salvat.', 'Sitio guardado.', 'Site enregistré.') }}</div>
      <section class="card">
        <h2>{{ tr('Sections', 'Secțiuni', 'Secciones', 'Sections') }}</h2>
        <div class="blocks">
          <div v-for="(block, i) in blocks" :key="i" class="block">
            <div class="handle">
              <button v-if="i > 0" @click="reorder(i, i - 1)" :disabled="busy">↑</button>
              <button v-if="i < blocks.length - 1" @click="reorder(i, i + 1)" :disabled="busy">↓</button>
            </div>
            <div class="content">
              <strong>{{ block.kind }}</strong>
              <input v-if="block.text" v-model="block.text" type="text" maxlength="200" :placeholder="tr('Text', 'Text', 'Texto', 'Texte')">
              <label v-if="block.color" class="color">
                {{ tr('Color', 'Culoare', 'Color', 'Couleur') }}
                <input v-model="block.color" type="color">
              </label>
              <label class="check">
                <input v-model="block.hidden" type="checkbox">
                {{ tr('Hidden', 'Ascuns', 'Oculto', 'Caché') }}
              </label>
            </div>
          </div>
        </div>
        <button @click="save" :disabled="busy">{{ tr('Save', 'Salvează', 'Guardar', 'Enregistrer') }}</button>
      </section>
    </div>
  </main>
</template>

<style scoped>
.workspace { min-height: 100vh; display: grid; grid-template-columns: var(--rail) 1fr; background: var(--background); color: var(--navy) }
aside { position: sticky; top: 0; height: 100vh; padding: 28px 20px; display: flex; flex-direction: column; background: var(--navy); color: white; gap: 12px }
.brand { font-size: 39px; font-weight: 850; letter-spacing: -.09em; margin-bottom: 35px }
.brand span { color: var(--light-blue) }
.rail-label { font-size: 10px; font-weight: 850; letter-spacing: .13em; color: var(--light-blue) }
aside a:not(.brand) { padding: 13px; border-radius: 8px; color: #c1d0e7; font-weight: 700 }
aside .active { background: #223b64; color: white !important }
.main { min-width: 0; padding: clamp(20px, 4vw, 48px); max-width: 1200px; width: 100%; margin: auto }
h1 { font-size: clamp(40px, 6vw, 80px); font-weight: 850; letter-spacing: -.07em; margin: 12px 0 }
h1 em { font-family: Allison, cursive; font-size: 1.2em; color: var(--deep-blue); font-weight: 400 }
.card { background: white; border: 1px solid var(--border); border-radius: 14px; padding: 24px }
h2 { font-size: 26px; font-weight: 850; margin: 0 0 20px }
.blocks { display: grid; gap: 12px; margin-bottom: 20px }
.block { display: grid; grid-template-columns: auto 1fr; gap: 12px; padding: 12px; border: 1px solid var(--border); border-radius: 8px; align-items: start }
.handle { display: flex; gap: 4px }
.handle button { padding: 4px 8px; font-size: 12px; background: var(--navy); color: white; border: none; border-radius: 4px; cursor: pointer }
.handle button:disabled { opacity: .5; cursor: not-allowed }
.content { display: grid; gap: 8px }
.content strong { font-size: 14px }
input[type="text"], input[type="color"] { width: 100%; padding: 8px; border: 1px solid var(--input); border-radius: 4px; font-size: 12px }
.color { display: grid; grid-template-columns: auto 1fr; gap: 8px; align-items: center }
.color input { width: 50px }
.check { display: flex; gap: 8px; align-items: center; font-size: 12px }
button { background: var(--navy); color: white; padding: 11px 15px; border: 1px solid var(--navy); border-radius: 8px; font-weight: 750; cursor: pointer }
button:disabled { opacity: .5; cursor: not-allowed }
.notice { padding: 12px; background: #e8f5e9; color: #2e7d32; border-radius: 8px; font-size: 12px }
</style>
