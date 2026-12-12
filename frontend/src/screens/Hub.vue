<script setup lang="ts">
import { ref } from "vue";
import type { State, Action } from "../data";
import Event from "../Event.vue";
import Cover from "../Cover.vue";
defineProps<{ data: State; busy: boolean; source?: number }>();
defineEmits<{ send: [Action] }>();
const city = ref(""),
  email = ref("");
</script>
<template>
  <div class="grid2">
    <section>
      <div class="flex items-center gap-5 mb-6">
        <div class="w-24">
          <Cover :title="data.title" :artist="data.artist" />
        </div>
        <div>
          <h3>{{ data.artist }}</h3>
          <p>{{ data.title }} · Single</p>
        </div>
      </div>
      <h2>Tricou „Unde scurte” · 25 €</h2>
      <p>Merch demo · Ridicare gratuită la concert</p>
      <form
        class="grid gap-3 mt-8"
        @submit.prevent="$emit('send', { path: 'demands', city, email })"
      >
        <h3>Cere un concert</h3>
        <input
          required
          v-model="city"
          maxlength="80"
          placeholder="Orașul tău"
          aria-label="Oraș"
        />
        <input
          required
          v-model="email"
          type="email"
          placeholder="Adresa de email"
          aria-label="Email"
        />
        <button class="primary" :disabled="busy">Trimite cererea</button>
      </form>
    </section>
    <section>
      <Event :event="data.event" />
      <div v-for="t in data.tiers" :key="t.id" class="row">
        <b>{{ t.name }} · {{ t.price }} €</b>
        <button
          class="primary"
          :disabled="busy || t.sold >= t.capacity"
          @click="
            $emit('send', {
              path: 'reservations',
              tierId: t.id,
              sourceVideoId: source,
            })
          "
        >
          {{ t.sold >= t.capacity ? "Epuizat" : "Rezervă " + t.name }}
        </button>
      </div>
      <p>Rezervările demo nu implică plăți.</p>
    </section>
  </div>
</template>
