<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { ArrowLeft, ArrowUpRight, Eye, Globe, Save, X } from '@lucide/vue';
import Artist from './Artist.vue';
import type { ArtistSite } from '../lib/artist';
import { request } from '../lib/session';

const props = defineProps<ArtistSite & { url: string | null }>();
const saved = ref(props.profile);
const name = ref(saved.value.name);
const bio = ref(saved.value.bio ?? '');
const profile = computed(() => ({ name: name.value.trim(), bio: bio.value.trim() || null }));
const dirty = computed(() => profile.value.name !== saved.value.name || profile.value.bio !== saved.value.bio);
const url = ref(props.url);
const publicUrl = computed(() => url.value ? new URL(url.value, location.origin).href : '');
const consent = ref(false);
const preview = ref<HTMLDialogElement>();
const showing = ref(false);
const busy = ref(false);
const error = ref('');
const notice = ref('');

function openPreview() {
  showing.value = true;
  preview.value?.showModal();
}

async function change(action: 'save' | 'publish' | 'unpublish') {
  if (busy.value) return;
  busy.value = true;
  error.value = notice.value = '';
  try {
    if (action === 'save') {
      const result = await request<Pick<ArtistSite, 'profile'> & { url: string | null }>('/api/v1/artist', 'PUT', profile.value);
      saved.value = result.profile;
      name.value = result.profile.name;
      bio.value = result.profile.bio ?? '';
      url.value = result.url;
      notice.value = 'Profile saved.';
    } else {
      const publish = action === 'publish';
      const result = await request<{ url: string | null }>('/api/v1/artist/publish', publish ? 'POST' : 'DELETE',
        publish ? { publication_consent: consent.value } : undefined);
      url.value = result.url;
      notice.value = publish ? 'Your website is live.' : 'Website unpublished. The old link no longer works.';
    }
    consent.value = false;
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'Could not update the website.';
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <Head title="Artist website" />
  <main class="editor">
    <header>
      <a href="/workspace"><ArrowLeft :size="18" /> Workspace</a>
      <button class="secondary" :disabled="!profile.name || busy" @click="openPreview"><Eye :size="18" /> Preview</button>
    </header>
    <h1>Artist website</h1>
    <p v-if="error" role="alert">{{ error }}</p>
    <p v-if="notice" role="status">{{ notice }}</p>
    <div class="columns">
      <form @submit.prevent="change('save')" @input="notice = ''; consent = false">
        <h2>Profile</h2>
        <label for="artist-name">Artist name</label>
        <input id="artist-name" v-model="name" :disabled="busy" maxlength="120" required aria-describedby="name-note" />
        <p id="name-note">This name also appears on your published Hubs and events.</p>
        <label for="artist-bio">Bio</label>
        <textarea id="artist-bio" v-model="bio" :disabled="busy" maxlength="1200" rows="6" />
        <p class="counter">{{ bio.length }} / 1200</p>
        <button :disabled="busy || !dirty || !profile.name"><Save :size="18" /> {{ url ? 'Save live changes' : 'Save profile' }}</button>
      </form>
      <section>
        <h2>{{ url ? 'Published' : 'Private' }}</h2>
        <p>Only published release Hubs and events appear here. The list updates automatically.</p>
        <div class="counts">
          <a href="/workspace">Releases <b>{{ releases.length }}</b></a>
          <a href="/workspace/tickets">Events <b>{{ events.length }}</b></a>
        </div>
        <template v-if="url">
          <a class="site-link" :href="url" target="_blank" rel="noopener noreferrer">{{ publicUrl }} <ArrowUpRight :size="18" /></a>
          <p>Unpublishing retires this link. Your Hubs and events stay live.</p>
          <button class="secondary danger" :disabled="busy" @click="change('unpublish')">Unpublish website</button>
        </template>
        <template v-else>
          <p v-if="dirty || !saved.name">Save your profile before publishing.</p>
          <label class="consent">
            <input v-model="consent" type="checkbox" :disabled="busy || dirty || !saved.name" />
            Make my profile public and link this site from my release Hubs.
          </label>
          <button :disabled="busy || dirty || !saved.name || !consent" @click="change('publish')"><Globe :size="18" /> Publish website</button>
        </template>
      </section>
    </div>
    <dialog ref="preview" aria-label="Artist website preview" @close="showing = false">
      <div class="bar">
        <b>{{ dirty ? 'Preview with unsaved edits' : 'Website preview' }}</b>
        <button autofocus class="secondary" @click="preview?.close()"><X :size="18" /> Close</button>
      </div>
      <Artist v-if="showing" :profile="profile" :releases="releases" :events="events" />
    </dialog>
  </main>
</template>

<style scoped>
.editor { width:min(1050px, 90%); margin:auto; padding:26px 0 80px; }
header, .bar, .counts a, button, a, .consent { display:flex; align-items:center; gap:10px; }
header, .bar, .counts a { justify-content:space-between; }
h1, h2 { letter-spacing:0; }
h1 { margin:42px 0 28px; font-size:2.25rem; }
h2 { margin-bottom:18px; }
.columns { display:grid; grid-template-columns:1.45fr 1fr; gap:42px; }
form, section { min-width:0; padding-top:24px; border-top:2px solid var(--navy); }
label { display:block; font-weight:800; margin:18px 0 8px; }
input:not([type=checkbox]), textarea { display:block; width:100%; border:1px solid #9ab0cc; padding:12px; border-radius:6px; background:white; }
input[type=checkbox] { width:20px; height:20px; flex-shrink:0; accent-color:var(--navy); }
textarea { resize:vertical; }
p { margin:8px 0; color:#455972; }
.counter { text-align:right; font-size:.8rem; }
.counts { margin:18px 0; }
.counts a { border-bottom:1px solid var(--border); }
.consent { font-weight:600; }
a { min-height:44px; color:var(--deep-blue); font-weight:800; }
a:hover, .site-link { text-decoration:underline; }
.site-link { overflow-wrap:anywhere; }
button { padding:10px 16px; border-radius:8px; min-height:44px; font-weight:800; background:var(--navy); color:white; border:1px solid; }
form button, section button { margin-top:16px; }
.secondary { background:white; color:var(--navy); }
button:hover:not(:disabled) { background:var(--deep-blue); color:white; }
button:disabled { opacity:.5; }
.danger, [role=alert] { color:var(--destructive); }
[role=status] { color:#16653a; }
[role] { margin-bottom:24px; font-weight:700; }
dialog { width:100%; height:100dvh; max-width:none; max-height:none; overscroll-behavior:contain; }
.bar { background:white; padding:8px 5%; position:sticky; top:0; z-index:2; }
@media (max-width:740px) {
  .columns { grid-template-columns:1fr; }
  h1 { font-size:1.8rem; margin:26px 0; }
}
</style>