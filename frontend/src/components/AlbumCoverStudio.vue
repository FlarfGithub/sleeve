<script setup lang="ts">
import { computed, onMounted, onBeforeUnmount, ref, shallowRef, watchEffect } from 'vue';
import { Download, Save, Sparkles, Undo2 } from '@lucide/vue';
import { draw, outputSize, preset, templates, type Preset } from '@/lib/coverDesign';
import { request } from '@/lib/session';
import type { AiOptions, AiResult } from '@/lib/workspaceAi';

const props = defineProps<{ endpoint: string; title: string; artist: string; disabled: boolean }>();
const emit = defineEmits<{ save: [Blob] }>();
const names: Record<Preset, string> = { portrait: 'Documentary portrait', flyer: 'Photocopied flyer', type: 'Typography-led', blank: 'Blank canvas' };
const design = ref(preset('portrait'));
const undo = shallowRef<typeof design.value>();
const photo = shallowRef<HTMLImageElement>();
const logo = shallowRef<HTMLImageElement>();
const proof = ref<HTMLCanvasElement>();
const thumbnail = ref<HTMLCanvasElement>();
const report = ref({ fits: true, lowResolution: false });
const error = ref('');
const exporting = ref(false);
const loading = ref(false);
const ai = ref<AiOptions>();
const aiError = ref('');
const prompt = ref('');
const consent = ref(false);
const aiBusy = ref(false);
const job = ref<string>();
const candidate = ref('');
const aiStatus = ref('');
const canExport = computed(() => !props.disabled && !loading.value && !exporting.value && report.value.fits && (design.value.showType || photo.value || logo.value));
let alive = true;
onBeforeUnmount(() => { alive = false; });

function choose(id: Preset) {
  undo.value = { ...design.value };
  design.value = preset(id);
}
function restore() {
  if (undo.value) design.value = undo.value;
  undo.value = undefined;
}
function render(canvas: HTMLCanvasElement) {
  const ctx = canvas.getContext('2d');
  if (!ctx) throw new Error('Canvas is unavailable.');
  return draw(ctx, design.value, props.title, props.artist, photo.value, logo.value);
}
watchEffect(() => {
  if (!proof.value || !thumbnail.value) return;
  report.value = render(proof.value);
  render(thumbnail.value);
}, { flush: 'post' });

async function localImage(event: Event, layer: 'photo' | 'logo') {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0];
  input.value = '';
  if (!file || loading.value) return;
  error.value = '';
  if (!['image/png','image/jpeg'].includes(file.type) || file.size > 10 * 1024 * 1024) {
    error.value = 'Choose a JPG or PNG up to 10 MB.';
    return;
  }
  const url = URL.createObjectURL(file);
  await setImage(url, layer);
  URL.revokeObjectURL(url);
}
async function setImage(url: string, layer: 'photo' | 'logo', remote = false) {
  if (loading.value) return;
  loading.value = true;
  error.value = '';
  const image = new Image();
  if (remote) { image.crossOrigin = 'anonymous'; image.referrerPolicy = 'no-referrer'; }
  image.src = url;
  try {
    await image.decode();
    if (Math.max(image.naturalWidth,image.naturalHeight) > 6000) throw new Error('Image dimensions must be at most 6000 px per side.');
    if (alive) (layer === 'photo' ? photo : logo).value = image;
  } catch (e) {
    error.value = remote ? 'Could not load the fal image into the editor. The current design is unchanged.' : (e instanceof Error ? e.message : 'Unreadable image.');
  } finally { loading.value = false; }
}

async function exportPng(save: boolean) {
  if (!canExport.value) return;
  exporting.value = true;
  error.value = '';
  try {
    await document.fonts.ready;
    if (!alive) return;
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = outputSize;
    if (!render(canvas).fits) throw new Error('The title does not fit. Choose another typography option.');
    const blob = await new Promise<Blob | null>(resolve => canvas.toBlob(resolve, 'image/png'));
    if (!blob) throw new Error('PNG export failed.');
    if (!alive) return;
    if (save) emit('save', blob);
    else {
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url; a.download = 'sleeve-cover.png'; a.click();
      setTimeout(() => URL.revokeObjectURL(url), 30000);
    }
  } catch (e) { error.value = e instanceof Error ? e.message : 'PNG export failed.'; }
  finally { exporting.value = false; }
}

async function options() {
  aiError.value = '';
  try {
    ai.value = await request<AiOptions>(props.endpoint);
    job.value = ai.value.coverId;
  } catch { aiError.value = 'AI settings unavailable. Local editing still works.'; }
}
onMounted(options);
async function callAi() {
  if (aiBusy.value || ai.value?.mode !== 'live' || !ai.value.actions['cover-draft'] || !consent.value) return;
  if (!job.value && !prompt.value.trim()) return;
  const checking = !!job.value;
  aiBusy.value = true;
  consent.value = false;
  aiError.value = '';
  try {
    const response = await request<AiResult>(`${props.endpoint}/cover-draft${checking ? `/${job.value}` : ''}`, 'POST',
      checking ? {consent:true} : {consent:true, prompt: `${prompt.value.trim()}\nSquare album illustration. No text, typography or logo.`});
    if (response.requestId) job.value = response.requestId;
    aiStatus.value = ({ IN_QUEUE: 'Queued', IN_PROGRESS: 'Generating', FAILED: 'Generation failed', COMPLETED: 'Candidate ready' })[response.status];
    if (response.url) candidate.value = response.url;
  } catch { aiError.value = checking ? 'Could not check the job. Try again or start a new draft.' : 'Submission not confirmed. Check fal history before retrying to avoid duplicate charges.'; }
  finally { aiBusy.value = false; }
}
</script>

<template>
  <section class="studio" aria-label="Make it with Sleeve">
    <div class="proofs"><canvas ref="proof" width="480" height="480" aria-label="Square cover proof" role="img" /><canvas ref="thumbnail" width="64" height="64" aria-label="64 pixel thumbnail" role="img" /></div>
    <fieldset :disabled="disabled || exporting">
      <legend>Composition proposals</legend>
      <div class="actions">
        <button v-for="(_, key) in templates" :key="key" type="button" :aria-pressed="design.grid === key" @click="choose(key)">{{ names[key] }}</button>
        <button type="button" title="Undo preset change" aria-label="Undo preset change" :disabled="!undo" @click="restore"><Undo2 :size="16" /></button>
      </div>
      <div class="controls">
        <label>Typography <select v-model="design.typography"><option v-for="(name, key) in names" :key="key" :value="key">{{ name }}</option></select></label>
        <label><input type="checkbox" v-model="design.showType" /> Title and artist</label>
        <label>Background <input type="color" v-model="design.background" /></label>
        <label>Ink <input type="color" v-model="design.ink" /></label>
        <label>Grain <input type="range" min="0" max="70" v-model.number="design.grain" /></label>
        <label>Title position <input type="range" min="-.07" max=".07" step=".01" v-model.number="design.titleOffset" /></label>
        <label>Photo / illustration <input type="file" accept="image/jpeg,image/png" :disabled="loading" @change="localImage($event, 'photo')" /></label>
        <label>Logo layer (locked placement) <input type="file" accept="image/jpeg,image/png" :disabled="loading" @change="localImage($event, 'logo')" /></label>
        <label v-if="photo">Horizontal crop <input type="range" min="0" max="1" step=".01" v-model.number="design.focalX" /></label>
        <label v-if="photo">Vertical crop <input type="range" min="0" max="1" step=".01" v-model.number="design.focalY" /></label>
      </div>
      <div class="actions">
        <button v-if="photo" type="button" :disabled="loading" @click="photo = undefined">Remove image</button>
        <button v-if="logo" type="button" :disabled="loading" @click="logo = undefined">Remove logo</button>
      </div>
      <details>
        <summary><Sparkles :size="16" /> AI background · fal</summary>
        <p v-if="aiError" role="alert">{{ aiError }}</p>
        <p v-if="ai?.mode === 'mock'">Offline mode. No image is generated or sent.</p>
        <p v-else-if="ai && !ai.actions['cover-draft']">fal is not enabled on this server.</p>
        <template v-else-if="ai">
          <label v-if="!job">Image brief <textarea v-model="prompt" maxlength="1900" rows="3" :disabled="aiBusy" @input="consent = false" /></label>
          <label v-if="!candidate"><input type="checkbox" v-model="consent" :disabled="aiBusy" /> {{ job ? 'I agree to check this request with fal.' : 'I have the rights to this brief and agree to send its text to fal. Charges may apply.' }}</label>
          <div class="actions">
            <button v-if="!candidate" type="button" :disabled="!consent || aiBusy || (!job && !prompt.trim())" @click="callAi">{{ aiBusy ? 'Working…' : job ? 'Check result' : 'Generate background' }}</button>
            <button v-if="job" type="button" :disabled="aiBusy" @click="job = undefined; candidate = ''; aiStatus = ''; consent = false">New request</button>
          </div>
          <p v-if="aiStatus" role="status">{{ aiStatus }}</p>
          <template v-if="candidate">
            <img class="candidate" :src="candidate" alt="fal candidate background" referrerpolicy="no-referrer" />
            <button type="button" :disabled="loading" @click="setImage(candidate, 'photo', true)">Use background</button>
          </template>
        </template>
        <button v-else-if="aiError" type="button" @click="options">Retry AI settings</button>
      </details>
      <p v-if="!report.fits" role="alert">Title overflows. Choose a different typography option.</p>
      <p v-if="report.lowResolution" role="status">The source image is smaller than its placement on the export.</p>
      <p v-if="error" role="alert">{{ error }}</p>
      <div class="actions">
        <button type="button" :disabled="!canExport" @click="exportPng(false)"><Download :size="16" /> Download PNG</button>
        <button type="button" :disabled="!canExport" @click="exportPng(true)"><Save :size="16" /> Save as album cover</button>
      </div>
    </fieldset>
    <small>Only the square PNG is saved to the album. Editor layers are temporary in this demo.</small>
  </section>
</template>

<style scoped>
.studio, fieldset { display:grid; gap:12px; min-width:0; }
.proofs { display:flex; gap:10px; align-items:end; }
canvas:first-child { width:min(calc(100% - 74px), 480px); height:auto; }
canvas:last-child { width:64px; height:64px; }
.actions { display:flex; flex-wrap:wrap; gap:6px; }
.controls { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%, 136px),1fr)); gap:8px; }
label { display:block; font-size:.85rem; }
select, input:not([type=checkbox]), textarea { display:block; width:100%; min-width:0; }
input[type=file] { font-size:.75rem; }
input[type=color] { max-width:60px; }
button { display:inline-flex; align-items:center; gap:5px; border:1px solid #c6c5be; border-radius:6px; padding:6px 9px; }
button[aria-pressed=true] { background:#242822; color:white; }
button:disabled { opacity:.45; }
summary { cursor:pointer; }
summary svg { display:inline-block; vertical-align:middle; }
.candidate { width:120px; display:block; margin-block:6px; }
</style>
