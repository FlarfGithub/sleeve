<script setup lang="ts">
import { ref, onDeactivated } from "vue";
import { ArrowUpRight, Volume2, VolumeX, ChartColumn } from "@lucide/vue";
import Cover from "../Cover.vue";
import type { State } from "../data";
import audio from "../demo.mp3";
defineProps<{ data: State }>();
defineEmits<{ go: [number, number] }>();
const selected = ref(0),
  player = ref<HTMLAudioElement>(),
  sound = ref(false);
function mute() {
  player.value?.pause();
  sound.value = false;
}
onDeactivated(mute);
</script>
<template>
  <div class="grid2">
    <section>
      <h2><ChartColumn />Diagnostic A/B</h2>
      <p>Simulare · primele 3 secunde</p>
      <button
        v-for="(v, i) in data.variants"
        :key="v.id"
        class="variant"
        :class="{ chosen: selected === i }"
        @click="selected = i"
      >
        <b>{{ v.label }} · {{ v.hook }}</b>
        <div class="bar"><i :style="{ width: v.retained + '%' }"></i></div>
        <span
          >{{ v.retained }}% la 3s · {{ v.chorus }}% la refren ·
          {{ v.clicks }} clickuri</span
        >
      </button>
      <p>
        Varianta A intră direct în poveste. Păstrează mai mulți ascultători până
        la refren și aduce mai multe clickuri spre pagina artistei.
      </p>
    </section>
    <div class="reel">
      <Cover
        :title="data.title"
        :artist="data.artist"
        :alternate="selected === 1"
      />
      <audio ref="player" :src="audio" loop></audio>
      <button
        class="sound"
        aria-label="Comută sunetul"
        @click="sound ? mute() : player?.play().then(() => (sound = true))"
      >
        <Volume2 v-if="sound" /><VolumeX v-else />
      </button>
      <h3>{{ data.variants[selected].hook }}</h3>
      <button
        class="primary"
        @click="$emit('go', 2, data.variants[selected].id)"
      >
        Vezi pagina artistei <ArrowUpRight />
      </button>
    </div>
  </div>
</template>
