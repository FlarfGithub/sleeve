<script setup lang="ts">
import { ref, computed } from 'vue';
import { Disc3, Import } from '@lucide/vue';
import { clock, type Album, type Summary } from '../lib/album';
import { request } from '../lib/session';
const props = defineProps<{ disabled: boolean; releaseId: number }>();
const emit = defineEmits<{ imported: [releaseId: number, masterId: number, coverId: number] }>();
const records = ref<Summary[]>([]);
const record = ref<Album>();
const choice = ref<number>();
const consent = ref(false);
const pending = ref(false);
const error = ref('');
const message = ref('');
const locked = computed(() => pending.value || props.disabled);
const base = '/api/workspace/albums';
async function perform(task: () => Promise<void>) {
  if (locked.value) return;
  pending.value = true;
  error.value = message.value = '';
  try { await task(); }
  catch (e) { error.value = e instanceof Error ? e.message : 'Could not load album.'; }
  finally { pending.value = false; }
}
function reset() {
  consent.value = false;
  choice.value = undefined;
  record.value = undefined;
}
function load(event: Event) {
  if (!(event.target as HTMLDetailsElement).open) return;
  perform(async () => {
    reset();
    records.value = (await request<{ data: Summary[] }>(base)).data.filter(a => a.status === 'ready');
  });
}
function select(event: Event) {
  const id = Number((event.target as HTMLSelectElement).value);
  perform(async () => {
    reset();
    if (id) record.value = await request<Album>(`${base}/${id}`);
  });
}
function copy() {
  const album = record.value;
  const id = choice.value;
  if (!album || !id || !consent.value) return;
  perform(async () => {
    const result = await request<{ master_id: number; cover_id: number }>(
      `/api/v1/releases/${props.releaseId}/album-track`, 'POST',
      { album_id: album.id, track_id: id, rights_consent: consent.value },
    );
    consent.value = false;
    message.value = 'Private copies saved to this release.';
    emit('imported', props.releaseId, result.master_id, result.cover_id);
  });
}
</script>
<template>
  <details class="album-import" @toggle="load">
    <summary><Disc3 :size="19" /> Import from Album Engine</summary>
    <form @submit.prevent="copy">
      <p v-if="pending" role="status">Loading…</p>
      <p v-if="error" role="alert">{{ error }}</p>
      <a v-if="!pending && !records.length" href="/workspace/albums">Open Album Engine to approve a record ↗</a>
      <label v-if="records.length">Approved album
        <select :disabled="locked" :value="record?.id ?? ''" @change="select">
          <option value="">Choose an album</option>
          <option v-for="item in records" :value="item.id" :key="item.id">{{ item.artist }} · {{ item.title }}</option>
        </select>
      </label>
      <p v-if="record?.status === 'draft'">Album changed. Review it in Album Engine.</p>
      <template v-if="record?.status === 'ready'">
        <label>Track
          <select v-model="choice" :disabled="locked" @change="consent=false;message=''">
            <option :value="undefined">Choose a track</option>
            <option v-for="t in record.tracks" :key="t.id" :value="t.id" :disabled="t.duration_ms < 15000">{{t.position}}. {{t.title}} · {{clock(t.duration_ms)}}</option>
          </select>
        </label>
        <small>MP3 or WAV · 15 s minimum · 100 MiB maximum</small>
        <label class="rights"><input type="checkbox" :disabled="locked || !choice" v-model="consent" /> I have rights to copy this track and cover to the release.</label>
        <button :disabled="locked || !choice || !consent"><Import :size="16" /> Copy track and cover</button>
        <p role="status" v-if="message">{{ message }}</p>
      </template>
    </form>
  </details>
</template>
<style scoped>
.album-import{margin:16px 0;border-block:1px solid var(--border);font-size:14px;color:var(--navy)}
summary,button,.rights{display:flex;align-items:center;gap:10px;cursor:pointer}summary{padding:14px 0;font-weight:800;color:var(--deep-blue)}
form,label{display:grid;gap:8px;min-width:0}form{gap:12px;padding-bottom:18px;animation:sleeve-rise .26s var(--sleeve-ease)}
select{width:100%;min-width:0;border:1px solid var(--border);padding:10px;border-radius:6px;background:white}
button{justify-content:center;background:var(--navy);color:white;font-weight:750;padding:12px;border-radius:8px}button:disabled{opacity:.5;cursor:not-allowed}
[role=alert]{color:#a3213b}a{text-decoration:underline}
</style>
