<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from "vue";
import { Head } from "@inertiajs/vue3";
import {
  ArrowLeft,
  ArrowDown,
  ArrowUp,
  Check,
  Disc3,
  ImagePlus,
  Music2,
  Pencil,
  Play,
  Plus,
  Save,
  Trash2,
  X,
} from "@lucide/vue";
import { request } from "../lib/session";
import {
  clock,
  detailsChanged,
  fileTitle,
  moveTrack,
  nextTrack,
  uploadFiles,
  type Album,
  type Details,
  type Summary,
  type Track,
} from "../lib/album";
import Destinations from "./Destinations.vue";

const props = defineProps<{ name: string }>();
const base = "/api/workspace/albums";
const maxTracks = 50;
const library = ref<Summary[]>([]);
const album = ref<Album>();
const url = computed(() => `${base}/${album.value?.id}`);
const revision = ref(Date.now());
const busy = ref(false);
const consent = ref(false);
const error = ref("");
const message = ref("");

const blank = (): Details => ({ title: "", artist: props.name, release_date: null });
const form = ref(blank());
const editing = ref<number>();
const title = ref("");
const dirty = computed(() => detailsChanged(form.value, album.value ?? blank()));
const renamed = computed(
  () =>
    editing.value !== undefined &&
    title.value !== album.value?.tracks.find((track) => track.id === editing.value)?.title,
);
const detailsLocked = computed(() => busy.value || editing.value !== undefined);
const locked = computed(() => detailsLocked.value || dirty.value);

const current = ref<number>();
const player = ref<HTMLAudioElement>();
const playing = ref(false);
const active = computed(() => album.value?.tracks.find((t) => t.id === current.value));

async function act(task: () => Promise<void>) {
  if (busy.value) return;
  busy.value = true;
  error.value = "";
  message.value = "";
  try {
    await task();
  } catch (e) {
    error.value = e instanceof Error ? e.message : "Could not save changes.";
    message.value = "";
  } finally {
    busy.value = false;
  }
}

function open(record?: Album) {
  const switched = album.value?.id !== record?.id;
  if (switched || !record?.tracks.some((track) => track.id === current.value)) stop();
  editing.value = undefined;
  consent.value = false;
  album.value = record;
  form.value = record
    ? { title: record.title, artist: record.artist, release_date: record.release_date ?? null }
    : blank();
  if (record) {
    const index = library.value.findIndex((item) => item.id === record.id);
    if (index === -1) library.value.unshift(record);
    else library.value[index] = record;
  }
  if (switched) {
    history.replaceState(
      history.state,
      "",
      "/workspace/albums" + (record ? `?album=${record.id}` : ""),
    );
  }
}

function select(id?: number) {
  if (busy.value || (id !== undefined && id === album.value?.id)) return;
  if ((dirty.value || renamed.value) && !confirm("Discard unsaved edits?")) return;
  return act(async () =>
    open(id === undefined ? undefined : await request<Album>(`${base}/${id}`)),
  );
}

function selectFromLibrary(event: Event) {
  const input = event.target as HTMLSelectElement;
  const value = input.value;
  // Keep the committed selection until the request succeeds, even on cancel or failure.
  input.value = String(album.value?.id ?? "");
  return select(value === "" ? undefined : Number(value));
}

onMounted(() =>
  act(async () => {
    library.value = (await request<{ data: Summary[] }>(base)).data;
    const id = Number(new URLSearchParams(location.search).get("album"));
    const item = library.value.find((a) => a.id === id) ?? library.value[0];
    if (item) open(await request<Album>(`${base}/${item.id}`));
  }),
);

function save() {
  if (detailsLocked.value || (album.value && !dirty.value)) return;
  return act(async () => {
    const data = { ...form.value, release_date: form.value.release_date || null };
    open(
      await request<Album>(album.value ? url.value : base, album.value ? "PATCH" : "POST", data),
    );
    message.value = "Album saved.";
  });
}

function change(path: string, method = "POST", body?: object) {
  return act(async () => {
    const record = await request<Album>(url.value + path, method, body);
    open(record);
    message.value =
      path === "/distribution"
        ? `Sent to ${record.distribution.platforms.length} destinations · Simulation only`
        : "Changes saved.";
  });
}

function upload(event: Event, kind: "cover" | "audio") {
  const input = event.target as HTMLInputElement;
  const files = Array.from(input.files ?? []);
  input.value = "";
  if (!files.length || locked.value || !album.value) return;
  const remaining = maxTracks - album.value.tracks.length;
  const endpoint = url.value + (kind === "audio" ? "/tracks" : "/cover");
  return act(async () => {
    if (kind === "audio" && files.length > remaining) {
      throw new Error(`Only ${remaining} track slots available. No files uploaded.`);
    }
    await uploadFiles(files, async (file, index) => {
      message.value = `Saving ${index + 1} of ${files.length} · ${file.name}`;
      const data = new FormData();
      data.set(kind, file);
      if (kind === "audio") data.set("title", fileTitle(file.name));
      open(await request<Album>(endpoint, "POST", data));
      if (kind === "cover") revision.value = Math.max(Date.now(), revision.value + 1);
    });
    message.value = "Upload complete.";
  });
}

function move(from: number, to: number) {
  if (album.value)
    change("/tracks/order", "PUT", {
      track_ids: moveTrack(
        album.value.tracks.map((t) => t.id),
        from,
        to,
      ),
    });
}
function remove(track?: Track) {
  if (!confirm(`Delete ${track?.title ?? album.value?.title} permanently?`)) return;
  if (track) return change(`/tracks/${track.id}`, "DELETE");
  return act(async () => {
    await request(url.value, "DELETE");
    library.value = library.value.filter((a) => a.id !== album.value?.id);
    open();
    message.value = "Album deleted.";
  });
}

function stop() {
  player.value?.pause();
  current.value = undefined;
  playing.value = false;
}
onBeforeUnmount(stop);

async function play(track?: Track) {
  if (!track) return stop();
  if (current.value !== track.id) stop();
  current.value = track.id;
  await nextTick();
  const audio = player.value;
  if (!audio || current.value !== track.id) return;
  try {
    await audio.play();
  } catch (e) {
    if (
      audio !== player.value ||
      current.value !== track.id ||
      (e instanceof Error && e.name === "AbortError")
    )
      return;
    stop();
    error.value = "This track could not be played in this browser.";
  }
}
</script>
<template>
  <Head title="Album Engine" />
  <main class="albums">
    <nav>
      <a href="/workspace"><ArrowLeft /> Workspace</a><a href="/workspace/artist">Artist website</a>
    </nav>
    <header>
      <h1>Album Engine<span>.</span></h1>
      <select
        aria-label="Album library"
        :value="album?.id ?? ''"
        :disabled="busy"
        @change="selectFromLibrary"
      >
        <option value="">New album</option>
        <option v-for="a in library" :key="a.id" :value="a.id">
          {{ a.title }} · {{ a.artist }}
        </option>
      </select>
      <button :disabled="busy" @click="select()"><Plus />New album</button>
    </header>
    <div class="notice" aria-live="polite">
      <span v-if="error" role="alert">{{ error }}</span
      ><template v-else>{{ message || (busy ? "Loading…" : "") }}</template>
    </div>
    <div class="desk">
      <section class="sleeve">
        <div class="art" :class="{ playing }">
          <img
            v-if="album?.has_cover"
            :key="revision"
            :src="`${url}/cover?v=${revision}`"
            alt="Album cover"
          />
          <div v-else class="placeholder">
            <Disc3 /><strong>{{ form.title || "Untitled" }}</strong><span>{{ form.artist }}</span>
          </div>
        </div>
        <label v-if="album" class="picker"
          ><ImagePlus />{{ album.has_cover ? "Replace cover" : "Add cover"
          }}<input
            type="file"
            accept="image/jpeg,image/png"
            aria-label="Cover file"
            :disabled="locked"
            @change="upload($event, 'cover')"
        /></label>
        <small v-if="album">Square JPG or PNG · 300–5000 px · 10 MB max</small>
      </section>
      <section>
        <form @submit.prevent="save">
          <h2>{{ album ? "Record details" : "New album" }}</h2>
          <label
            >Album title<input
              required
              maxlength="160"
              v-model.trim="form.title"
              :disabled="detailsLocked"
          /></label>
          <div class="pair">
            <label
              >Artist<input
                required
                maxlength="160"
                v-model.trim="form.artist"
                :disabled="detailsLocked"
            /></label>
            <label
              >Release date<input type="date" v-model="form.release_date" :disabled="detailsLocked"
            /></label>
          </div>
          <div class="actions">
            <button :disabled="detailsLocked || (!!album && !dirty)">
              <Save />{{ album ? "Save details" : "Create album" }}
            </button>
            <button
              v-if="album && dirty"
              class="quiet"
              type="button"
              :disabled="busy"
              @click="open(album)"
            >
              Discard
            </button>
          </div>
        </form>
        <template v-if="album">
          <section class="tracks">
            <h2>
              Tracklist
              <small
                >{{ album.tracks.length }} / {{ maxTracks }} · {{ clock(album.duration_ms) }}</small
              >
            </h2>
            <label class="picker"
              ><Music2 />Add tracks<input
                type="file"
                multiple
                accept=".mp3,.wav,.flac"
                :disabled="locked || album.tracks.length >= maxTracks"
                aria-label="Audio files"
                @change="upload($event, 'audio')"
            /></label>
            <small>MP3, WAV or FLAC · 200 MB per track</small>
            <div v-if="active" class="player">
              <b>{{ active.title }}</b
              ><audio
                controls
                :key="active.id"
                ref="player"
                :src="`${url}/tracks/${active.id}/audio`"
                @play="playing = true"
                @pause="playing = false"
                @ended="play(nextTrack(album.tracks, active.id))"
              ></audio>
            </div>
            <TransitionGroup tag="ol" name="track">
              <li
                v-for="(track, i) in album.tracks"
                :key="track.id"
                :class="{ selected: track.id === active?.id }"
              >
                <template v-if="editing === track.id">
                  <input
                    aria-label="Track title"
                    :disabled="busy"
                    v-model.trim="title"
                    maxlength="160"
                    @keydown.esc="editing = undefined"
                  />
                  <button
                    title="Save title"
                    :disabled="busy || !title || !renamed"
                    @click="change(`/tracks/${track.id}`, 'PATCH', { title })"
                  >
                    <Check />
                  </button>
                  <button title="Cancel edit" :disabled="busy" @click="editing = undefined">
                    <X />
                  </button>
                </template>
                <template v-else>
                  <button class="song" :title="'Play ' + track.title" @click="play(track)">
                    <Play />{{ track.position }}. {{ track.title }}</button
                  ><small>{{ clock(track.duration_ms) }}</small>
                  <div class="tools">
                    <button title="Move up" :disabled="locked || i === 0" @click="move(i, i - 1)">
                      <ArrowUp />
                    </button>
                    <button
                      title="Move down"
                      :disabled="locked || i === album.tracks.length - 1"
                      @click="move(i, i + 1)"
                    >
                      <ArrowDown />
                    </button>
                    <button
                      title="Rename track"
                      :disabled="locked"
                      @click="
                        editing = track.id;
                        title = track.title;
                      "
                    >
                      <Pencil />
                    </button>
                    <button title="Delete track" :disabled="locked" @click="remove(track)">
                      <Trash2 />
                    </button>
                  </div>
                </template>
              </li>
            </TransitionGroup>
          </section>
          <section class="approval">
            <h2>{{ album.status === "ready" ? "Approved · Private" : "Release checklist" }}</h2>
            <p v-for="issue in album.issues" :key="issue">{{ issue }}</p>
            <template v-if="album.status === 'draft'">
              <label class="consent"
                ><input type="checkbox" v-model="consent" :disabled="locked" /> I have rights to the
                tracks and artwork.</label
              >
              <button
                :disabled="locked || !consent || !!Object.keys(album.issues).length"
                @click="change('/ready', 'POST', { rights_consent: consent })"
              >
                <Check />Approve album
              </button>
            </template>
            <template v-else>
              <p>Edits reset approval and simulation.</p>
              <button
                v-if="album.distribution.status === 'draft'"
                :disabled="locked"
                @click="change('/distribution')"
              >
                Simulate distribution
              </button>
              <Destinations :key="album.id" :distribution="album.distribution" />
            </template>
          </section>
          <button class="danger" :disabled="locked" @click="remove()">
            <Trash2 />Delete album
          </button>
        </template>
      </section>
    </div>
  </main>
</template>
<style scoped>
.albums {
  width: min(1140px, 100%);
  margin: auto;
  padding: 24px;
  color: var(--navy);
  animation: sleeve-rise 0.4s var(--sleeve-ease);
}
nav,
header,
.actions,
.tools,
li,
button,
a,
.picker,
.consent,
.player {
  display: flex;
  align-items: center;
  gap: 10px;
}
nav,
header {
  justify-content: space-between;
  flex-wrap: wrap;
}
nav {
  font-size: 14px;
  font-weight: 750;
}
header {
  padding: 28px 0 18px;
  border-bottom: 1px solid var(--border);
}
h1 {
  font-size: 40px;
  line-height: 1.2;
  font-weight: 850;
  flex: 1 1 300px;
}
h1 span {
  color: #3879dc;
}
h2 {
  font-weight: 850;
  font-size: 22px;
  margin-bottom: 16px;
}
small {
  font-size: 12px;
  color: #536882;
  font-weight: 600;
}
.notice {
  position: sticky;
  top: 0;
  z-index: 3;
  min-height: 36px;
  background: var(--background);
  color: #15644e;
  font-weight: 700;
  font-size: 14px;
  padding: 8px 0;
  overflow-wrap: anywhere;
}
.notice span,
.danger {
  color: #a3213b;
}
.desk {
  display: grid;
  grid-template-columns: minmax(0, 2fr) minmax(0, 3fr);
  gap: 7%;
  align-items: start;
}
.sleeve {
  position: sticky;
  top: 52px;
}
.art {
  position: relative;
  width: 80%;
  aspect-ratio: 1;
  margin: 0 0 24px;
  isolation: isolate;
}
.art:before {
  content: "";
  position: absolute;
  inset: 3% -24% 3% 30%;
  border-radius: 50%;
  background:
    radial-gradient(circle, white 1%, #f8ac96 1% 15%, transparent 15%),
    repeating-radial-gradient(circle, #10203f 0 2px, #1b3152 3px 4px);
  z-index: -1;
  animation: disc 9s linear infinite paused;
}
.playing:before {
  animation-play-state: running;
}
@keyframes disc {
  to {
    rotate: 360deg;
  }
}
.art img,
.placeholder {
  width: 100%;
  height: 100%;
  object-fit: cover;
  box-shadow: 0 10px 18px #101f3e20;
  animation: sleeve-rise 0.4s var(--sleeve-ease);
}
.placeholder {
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  padding: 9%;
  background: var(--stage-blue);
  overflow: hidden;
}
.placeholder strong {
  font-size: 28px;
  line-height: 1.1;
  overflow-wrap: anywhere;
  display: -webkit-box;
  -webkit-line-clamp: 3;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.placeholder span {
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.placeholder svg {
  width: 36px;
  height: 36px;
}
button,
.picker {
  font-weight: 750;
  font-size: 14px;
  cursor: pointer;
  border-radius: 8px;
  justify-content: center;
  padding: 12px 16px;
  background: var(--navy);
  color: white;
  transition:
    background 0.18s,
    translate 0.18s;
}
button:hover:not(:disabled),
.picker:hover {
  background: var(--deep-blue);
  color: white;
  translate: 0 -1px;
}
button:disabled,
.picker:has(:disabled) {
  opacity: 0.45;
  cursor: not-allowed;
}
svg {
  width: 17px;
  height: 17px;
  flex: none;
}
.picker {
  position: relative;
  background: var(--ice-blue);
  color: var(--deep-blue);
  margin-bottom: 6px;
}
.picker:focus-within {
  outline: 2px solid var(--ring);
}
.picker input {
  position: absolute;
  inset: 0;
  opacity: 0;
  cursor: inherit;
  width: 100%;
  height: 100%;
}
select,
input:not([type="checkbox"]) {
  min-width: 0;
  max-width: 100%;
  border: 1px solid var(--input);
  background: white;
  color: var(--navy);
  padding: 11px;
  border-radius: 7px;
  font-size: 15px;
}
select {
  width: 220px;
}
form label {
  display: grid;
  gap: 6px;
  margin-bottom: 16px;
  font-size: 13px;
  font-weight: 750;
  min-width: 0;
}
.pair {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
}
.tracks,
.approval {
  border-top: 1px solid var(--border);
  margin: 26px 0;
  padding-top: 22px;
}
.approval p,
.consent {
  font-size: 14px;
  margin-bottom: 12px;
}
.player {
  margin: 12px 0;
  flex-wrap: wrap;
  overflow-wrap: anywhere;
}
audio {
  width: 100%;
  min-width: 0;
}
.tools {
  gap: 1px;
}
li {
  padding: 10px 0;
  border-bottom: 1px solid var(--border);
}
li button,
.quiet,
.danger {
  background: transparent;
  color: inherit;
  padding: 8px;
}
li input,
.song {
  flex: 1;
  min-width: 0;
}
.song {
  justify-content: flex-start;
  overflow-wrap: anywhere;
  text-align: left;
}
.danger {
  color: #a3213b;
}
.selected {
  background: var(--ice-blue);
}
.track-move,
.track-enter-active {
  transition:
    transform 0.32s var(--sleeve-ease),
    opacity 0.3s;
}
.track-enter-from {
  opacity: 0;
  transform: translateY(6px);
}
@media (max-width: 760px) {
  .albums {
    padding: 16px;
  }
  .desk {
    grid-template-columns: minmax(0, 1fr);
    gap: 24px;
  }
  .sleeve {
    position: static;
  }
  .art {
    max-width: 250px;
    margin-left: auto;
    margin-right: auto;
    translate: -10% 0;
  }
  .placeholder strong {
    font-size: 22px;
  }
  h1 {
    font-size: 30px;
  }
  select {
    flex: 1;
  }
  .pair {
    grid-template-columns: 1fr;
    gap: 0;
  }
  li {
    flex-wrap: wrap;
  }
  .tools {
    width: 100%;
    justify-content: end;
  }
  .tools button {
    padding: 11px;
  }
}
</style>
