<script setup lang="ts">
import type { State } from "./data";
defineProps<{ event: State["event"] }>();
</script>
<template>
  <h2>{{ event.city }} · {{ event.venue }}</h2>
  <p>
    {{
      new Date(event.date + "T12:00:00").toLocaleDateString("ro-RO", {
        dateStyle: "long",
      })
    }}
  </p>
  <div class="flex items-center justify-between mt-6">
    <strong class="text-3xl"
      >{{ Math.floor((event.funded / event.target) * 100) }}%</strong
    ><span class="tag">{{
      event.status === "confirmed" ? "Confirmat" : "Propus"
    }}</span>
  </div>
  <div class="bar">
    <i
      :style="{
        width: Math.min(100, (event.funded / event.target) * 100) + '%',
      }"
    ></i>
  </div>
  <p>{{ event.funded }} € din {{ event.target }} €</p>
</template>
