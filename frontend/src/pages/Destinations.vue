<script setup lang="ts">
import { computed, ref } from 'vue';
import { Check, Search, Clock3, ChevronDown } from '@lucide/vue';
import type { Distribution } from '../lib/distribution';
const props = defineProps<{ distribution: Distribution }>();
const query = ref('');
const found = computed(() => props.distribution.platforms.filter(item =>
  item.label.toLocaleLowerCase().includes(query.value.trim().toLocaleLowerCase())));
const sent = computed(() => props.distribution.status === 'distributed');
</script>
<template>
  <details class="destinations">
    <summary><span>{{ sent ? 'Sent to' : 'Preview' }} {{ distribution.platforms.length }} destinations · Simulation</span><ChevronDown :size="17"/></summary>
    <label><Search :size="16"/><input type="search" aria-label="Search destinations" v-model="query" placeholder="Search platforms" /></label>
    <ul aria-label="Simulated distribution destinations">
      <li v-for="(item, n) in found" :key="item.platform" :style="{animationDelay: Math.min(n, 8)*32+'ms'}">
        <Check v-if="item.status === 'distributed'" :size="15"/><Clock3 v-else :size="15"/>
        <strong>{{ item.label }}</strong><small>{{ item.status === 'distributed' ? 'Sent' : 'Draft' }}</small>
      </li>
    </ul>
    <p v-if="!found.length" role="status">No matching destination.</p>
    <p>Simulation only. No music was sent to any platform.</p>
  </details>
</template>
<style scoped>
.destinations{color:var(--navy);margin-top:16px;font-size:13px;min-width:0}
summary,label,li{display:flex;align-items:center;gap:8px}summary{cursor:pointer;font-weight:800;justify-content:space-between;background:var(--ice-blue);padding:13px;border-radius:8px}summary::-webkit-details-marker{display:none}summary svg{transition:transform .2s}details[open] summary svg{transform:rotate(180deg)}label{margin:14px 0;border-bottom:1px solid var(--input);padding:8px}input{min-width:0;width:100%;background:transparent}ul{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,190px),1fr));max-height:285px;overflow:auto;gap:0 16px}li{padding:10px 0;border-bottom:1px solid var(--border);animation:sleeve-rise .28s var(--sleeve-ease) backwards;overflow-wrap:anywhere}li svg{color:#11765b;flex:none}small{margin-left:auto}p{margin-top:10px;color:#465e78}
</style>
