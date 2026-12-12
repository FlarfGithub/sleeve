<script setup lang="ts">
import { computed } from 'vue';

type Platform = { platform: string; status: 'draft' | 'distributed' };
type Distribution = { mode: 'simulated'; status: 'draft' | 'distributed'; distributed_at: string | null; platforms: Platform[] };
const props = defineProps<{ title: string; releaseType: string; distribution: Distribution; busy: boolean; hasMaster: boolean; hasCover: boolean; hasPreviews: boolean }>();
const emit = defineEmits<{ distribute: [] }>();
const released = computed(() => props.distribution.status === 'distributed');
const names: Record<string, string> = { spotify: 'Spotify', apple_music: 'Apple Music', youtube_music: 'YouTube Music', deezer: 'Deezer' };
const marks: Record<string, string> = { spotify: 'S', apple_music: '♪', youtube_music: '▶', deezer: 'D' };
</script>

<template>
  <section class="release-overview" aria-labelledby="release-heading">
    <div class="hero">
      <div class="hero-copy">
        <div class="kicker">RELEASE CONTROL &nbsp; / &nbsp; {{ releaseType }}</div>
        <div class="status" :class="{ ready: released }"><span aria-hidden="true">{{ released ? '✓' : '○' }}</span> {{ released ? 'Distributed · Demo' : 'Draft · Demo' }}</div>
        <h2 id="release-heading" tabindex="-1">{{ title }}<span>.</span></h2>
        <p v-if="released">Your release is approved. Now make it travel.</p>
        <p v-else>Simulate your release in one click and move straight into the creative workspace.</p>
      </div>
      <div class="record" aria-hidden="true"><div class="record-disc"><div class="record-label">s<span>.</span></div></div></div>
    </div>
    <div class="body">
      <div class="distribution">
        <div><h3>Distribution</h3><p class="muted">Demo simulation only. No music or data is sent to streaming services.</p></div>
        <button v-if="!released" type="button" class="distribute" :disabled="busy" @click="emit('distribute')">Simulate distribution ↗</button>
        <div v-else class="approval" role="status">✓ Approved instantly</div>
      </div>
      <div class="platforms" aria-label="Simulated distribution destinations">
        <div v-for="p in distribution.platforms" :key="p.platform" class="platform">
          <span class="mark" aria-hidden="true">{{ marks[p.platform] || '♪' }}</span>
          <div><strong>{{ names[p.platform] || p.platform }}</strong><small>{{ p.status === 'distributed' ? 'Distributed (simulated)' : 'Awaiting simulation' }}</small></div>
          <span class="tick" aria-hidden="true">{{ p.status === 'distributed' ? '✓' : '○' }}</span>
        </div>
      </div>
      <div class="next">
        <div class="kicker">YOUR POST-RELEASE TOOLKIT</div>
        <h3>What comes next?</h3>
        <div class="tool-grid">
          <a href="#release-media"><span class="number">01</span><strong>Studio</strong><small>{{ hasMaster && hasCover ? 'Media ready' : 'Upload master and artwork' }}</small><span class="arrow" aria-hidden="true">↗</span></a>
          <a href="#release-jackpot"><span class="number">02</span><strong>Jackpot</strong><small>{{ hasPreviews ? 'Preview ready to share' : 'Create A/B video previews' }}</small><span class="arrow" aria-hidden="true">↗</span></a>
          <a href="#release-hub"><span class="number">03</span><strong>Hub</strong><small>Publish your page and track visits</small><span class="arrow" aria-hidden="true">↗</span></a>
          <a href="/workspace/tickets"><span class="number">04</span><strong>Tickets</strong><small>Manage artist events</small><span class="arrow" aria-hidden="true">↗</span></a>
        </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
.release-overview{overflow:hidden;background:white;border:1px solid var(--border);border-radius:14px;color:var(--navy);min-width:0}.hero{position:relative;display:grid;grid-template-columns:minmax(0,1fr) 150px;align-items:center;gap:12px;padding:28px 24px;min-height:210px;background:radial-gradient(ellipse at 86% 54%,#284f83 0%,var(--navy) 62%);color:var(--ice-blue);isolation:isolate;overflow:hidden}.hero-copy{position:relative;z-index:1;min-width:0}.kicker{font-size:10px;font-weight:850;letter-spacing:.13em;text-transform:uppercase;color:var(--deep-blue)}.hero .kicker{color:var(--light-blue)}.status{display:inline-flex;align-items:center;gap:5px;font-weight:800;font-size:11px;padding:5px 9px;border:1px solid #6f86a5;border-radius:20px;margin-top:14px;color:#d0def0}.status.ready{background:#d7eaff;color:var(--navy);border-color:#d7eaff}.hero h2{margin:10px 0 8px;font-size:clamp(28px,4.2vw,52px);font-weight:850;letter-spacing:-.06em;line-height:1.04;overflow-wrap:anywhere;color:white}.hero h2:focus-visible{outline:2px solid var(--light-blue);outline-offset:3px}.hero h2 span,.record-label span{color:var(--light-blue)}.hero p{color:#c3d6ef;font-size:14px;line-height:1.5;margin:0}.record{perspective:500px;display:grid;place-items:center;pointer-events:none}.record-disc{width:136px;aspect-ratio:1;border-radius:50%;display:grid;place-items:center;box-shadow:0 12px 30px #030e245e;background:repeating-radial-gradient(circle,#172b4c 0 2px,#111f37 3px 4px);border:1px solid #5b7ca9;transform:rotateX(14deg) rotateY(-26deg);animation:float-record 6s ease-in-out infinite alternate}.record-label{width:43%;aspect-ratio:1;border:1px solid #a7cdfa;border-radius:50%;display:grid;place-content:center;grid-auto-flow:column;background:#2c5794;color:white;font-size:30px;font-weight:850;letter-spacing:-.1em}.body{padding:22px 24px}.distribution{display:flex;justify-content:space-between;align-items:center;gap:12px}.distribution h3,.next h3{margin:0 0 5px;font-size:19px;font-weight:850;letter-spacing:-.035em}.muted{color:#5e738e;font-size:12px;line-height:1.5;margin:0}.approval{font-weight:800;font-size:11px;color:#186545;white-space:nowrap}.distribute{background:var(--navy);color:white;border-radius:8px;font-size:12px;font-weight:800;padding:11px 14px;white-space:nowrap}.distribute:disabled{opacity:.55;cursor:not-allowed}.platforms,.tool-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px;margin-top:16px}.platform{display:flex;align-items:center;gap:9px;padding:12px 10px;border:1px solid var(--border);border-radius:9px;min-width:0;background:var(--background)}.mark{display:grid;place-items:center;flex:0 0 30px;width:30px;height:30px;border-radius:50%;background:var(--navy);color:var(--light-blue);font-weight:850}.platform div{min-width:0;flex:1}.platform strong,.tool-grid strong{display:block;font-size:13px;font-weight:850;overflow-wrap:anywhere}.platform small,.tool-grid small{display:block;font-size:11px;line-height:1.4;color:#5e738e;overflow-wrap:anywhere}.tick{font-size:14px;color:var(--deep-blue);font-weight:850}.next{border-top:1px solid var(--border);padding-top:22px;margin-top:22px}.next h3{margin-top:7px}.tool-grid a{position:relative;display:grid;gap:5px;border:1px solid var(--border);padding:12px 28px 12px 12px;border-radius:9px;color:var(--navy);transition:background .2s,border-color .2s,transform .2s}.tool-grid a:hover,.tool-grid a:focus-visible{background:var(--ice-blue);border-color:var(--light-blue);transform:translateY(-2px)}.number{font-size:10px;color:var(--deep-blue);font-weight:850}.arrow{position:absolute;right:12px;top:12px;color:var(--deep-blue);font-weight:800}@keyframes float-record{to{transform:translateY(-7px) rotateX(5deg) rotateY(-12deg)}}@media(max-width:500px){.hero{grid-template-columns:minmax(0,1fr) 70px;padding:22px 18px}.record-disc{width:75px}.record-label{font-size:20px}.body{padding:18px}.distribution{align-items:flex-start;flex-direction:column}.platforms{grid-template-columns:1fr}.tool-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(prefers-reduced-motion:reduce){.record-disc{animation:none}.tool-grid a{transition:none;transform:none}}
</style>
