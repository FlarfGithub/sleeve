<script setup lang="ts">
import type { State } from "../data";
import Event from "../Event.vue";
defineProps<{ data: State }>();
defineEmits<{ go: [number] }>();
</script>
<template>
  <div class="grid2">
    <section>
      <Event :event="data.event" />
      <div class="row">
        Încasări brute <b>{{ data.event.funded }} €</b>
      </div>
      <div class="row">
        Comision platformă (5%) <b>−{{ data.event.fees }} €</b>
      </div>
      <div class="row">
        Încasări nete <b>{{ data.event.funded - data.event.fees }} €</b>
      </div>
      <div class="row">
        Profit după bugetul sălii
        <b>{{ data.event.funded - data.event.fees - data.event.target }} €</b>
      </div>
    </section>
    <section>
      <h2>Cereri de concert</h2>
      <div v-for="(count, city) in data.demands" :key="city" class="row">
        {{ city }} <b>{{ count }}</b>
      </div>
      <button class="primary mt-6" @click="$emit('go', 2)">
        Vezi biletele
      </button>
    </section>
  </div>
</template>
