<script setup lang="ts">
import { computed } from "vue";
import { Wallet, Users, ArrowUpRight, Ticket } from "@lucide/vue";
import { Button } from "@/components/ui/button";
import { Empty, EmptyTitle, EmptyDescription } from "@/components/ui/empty";
import {
  Table,
  TableBody,
  TableRow,
  TableCell,
  TableHeader,
  TableHead,
} from "@/components/ui/table";
import { Progress } from "@/components/ui/progress";
import { amounts, euro, cityList, tierName } from "@/lib/tickets";
import Event from "@/Event.vue";
import type { State } from "@/data";
const props = defineProps<{ data: State; busy: boolean }>();
defineEmits<{ go: [number]; checkout: [number] }>();
const budget = computed(() => amounts(props.data.event));
const cities = computed(() => cityList(props.data.demands));
const seats = computed(() =>
  props.data.tiers.reduce((sum, t) => sum + t.capacity - t.sold, 0),
);
</script>
<template>
  <div class="grid2 enter">
    <div class="stack">
      <Event :event="data.event" />
      <div class="panel">
        <h2 class="mb-5"><Ticket />Categorii de bilete</h2>
        <Table v-if="data.tiers.length">
          <TableHeader>
            <TableRow
              ><TableHead>Categorie</TableHead><TableHead>Preț</TableHead
              ><TableHead class="hide-small">Libere / total</TableHead
              ><TableHead
                ><span class="sr-only">Rezervări</span></TableHead
              ></TableRow
            >
          </TableHeader>
          <TableBody>
            <TableRow v-for="t of data.tiers" :key="t.id">
              <TableCell
                ><b>{{ tierName(t.name) }}</b>
                <p class="show-small hint">
                  {{ t.capacity - t.sold }} din {{ t.capacity }} libere
                </p></TableCell
              >
              <TableCell>{{ euro(t.price) }}</TableCell>
              <TableCell class="hide-small"
                >{{ t.capacity - t.sold }} / {{ t.capacity }}</TableCell
              >
              <TableCell class="text-right">
                <Button
                  :disabled="
                    busy ||
                    t.sold >= t.capacity ||
                    data.event.status === 'cancelled'
                  "
                  size="sm"
                  :aria-label="'Rezervă ' + tierName(t.name)"
                  @click="$emit('checkout', t.id)"
                  >{{ t.sold >= t.capacity ? "Epuizat" : "Rezervă" }}</Button
                >
              </TableCell>
            </TableRow>
          </TableBody>
        </Table>
        <Empty v-else
          ><EmptyTitle>Nu există categorii de bilete</EmptyTitle></Empty
        >
        <p class="hint mt-4">
          {{ seats }} locuri disponibile · Rezervări demo fără plată
        </p>
      </div>
    </div>
    <div class="stack">
      <div class="panel">
        <h2 class="mb-3"><Wallet />Bugetul concertului</h2>
        <div class="row">
          Încasări brute <b>{{ euro(data.event.funded) }}</b>
        </div>
        <div class="row">
          Comision platformă (5%) <b>−{{ euro(data.event.fees) }}</b>
        </div>
        <div class="row text-deep-blue font-bold">
          Net artist <strong class="text-xl">{{ euro(budget.net) }}</strong>
        </div>
        <div class="row">
          Sold după bugetul sălii <b>{{ euro(budget.balance) }}</b>
        </div>
        <p class="hint mt-5">
          Confirmarea depinde de încasările brute. Soldul include comisionul și
          bugetul sălii de {{ euro(data.event.target) }}.
        </p>
      </div>
      <div class="panel stack">
        <h2><Users />Cereri de concert</h2>
        <Empty v-if="!cities.length"
          ><EmptyTitle>Nicio cerere</EmptyTitle
          ><EmptyDescription
            >Fanii pot propune orașe din Artist Hub.</EmptyDescription
          ></Empty
        >
        <div class="city" v-for="[city, count] of cities" :key="city">
          <span class="wrap-anywhere">{{ city }}</span><Progress
            :aria-label="city"
            :model-value="(count / cities[0][1]) * 100"
          /><b>{{ count }}</b>
        </div>
        <Button variant="outline" @click="$emit('go', 2)"
          >Deschide Artist Hub <ArrowUpRight
        /></Button>
      </div>
    </div>
  </div>
</template>
<style scoped>
.city {
  display: grid;
  grid-template-columns: 30% 1fr 30px;
  align-items: center;
  gap: 14px;
}
.city b {
  text-align: right;
}
.panel {
  container-type: inline-size;
}
td {
  padding: 17px 6px;
}
th {
  padding-inline: 6px;
}
.show-small {
  display: none;
}
@container (max-width:440px) {
  .hide-small {
    display: none;
  }
  .show-small {
    display: block;
  }
  td {
    padding-inline: 2px;
    white-space: normal;
  }
}
</style>
