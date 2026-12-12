<script setup lang="ts">
import { Ticket } from "@lucide/vue";
import { Button } from "@/components/ui/button";
import { Empty, EmptyTitle } from "@/components/ui/empty";
import { tierName, euro } from "@/lib/tickets";
import type { State } from "@/data";
defineProps<{ data: State; busy: boolean }>();
defineEmits<{ checkout: [number] }>();
</script>
<template>
  <div class="panel">
    <h2 class="mb-2"><Ticket />Bilete</h2>
    <Empty v-if="!data.tiers.length"
      ><EmptyTitle>Nu sunt bilete disponibile</EmptyTitle></Empty
    >
    <div class="row" v-for="tier of data.tiers" :key="tier.id">
      <div>
        <b>{{ tierName(tier.name) }}</b>
        <p class="hint">
          {{ tier.capacity - tier.sold }} din {{ tier.capacity }} disponibile
        </p>
      </div>
      <b class="ml-auto whitespace-nowrap">{{ euro(tier.price) }}</b>
      <Button
        :disabled="
          busy ||
          tier.sold >= tier.capacity ||
          data.event.status === 'cancelled'
        "
        :aria-label="'Rezervă ' + tierName(tier.name)"
        size="sm"
        @click="$emit('checkout', tier.id)"
        >{{ tier.sold >= tier.capacity ? "Epuizat" : "Rezervă" }}</Button
      >
    </div>
    <p class="hint mt-4">Rezervările demo nu implică plăți.</p>
  </div>
</template>
<style scoped>
@media (max-width: 430px) {
  .row {
    font-size: 13px;
    gap: 8px;
  }
  .hint {
    font-size: 12px;
  }
}
</style>
