<script setup lang="ts">
import { Ticket, CircleCheck } from "@lucide/vue";
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogDescription,
} from "@/components/ui/dialog";
import { Button } from "@/components/ui/button";
import { tierName, eventDate, euro } from "@/lib/tickets";
import type { State } from "@/data";
defineProps<{
  tier: State["tiers"][number];
  event: State["event"];
  busy: boolean;
  confirmed: boolean;
  publicView: boolean;
}>();
defineEmits<{ confirm: []; close: []; tickets: [] }>();
</script>
<template>
  <Dialog
    :open="true"
    @update:open="
      (open) => {
        if (!open && !busy) $emit('close');
      }
    "
  >
    <DialogContent class="bg-white gap-5">
      <DialogHeader>
        <DialogTitle>{{
          confirmed ? "Rezervare confirmată" : "Rezervare demo"
        }}</DialogTitle>
        <DialogDescription
          >{{
            confirmed
              ? "Locul tău a fost înregistrat în demo."
              : "Verifică detaliile înainte de confirmare."
          }}
          Nu se efectuează plăți.</DialogDescription
        >
      </DialogHeader>
      <div class="rounded-xl bg-navy text-white p-5 space-y-3">
        <div class="between">
          <strong class="text-xl">{{ event.venue }}</strong
          ><CircleCheck v-if="confirmed" class="text-light-blue" /><Ticket
            v-else
          />
        </div>
        <div>{{ event.city }} · {{ eventDate(event.date) }}</div>
        <div class="between pt-3 border-t border-dashed border-white/40">
          <b>1 × {{ tierName(tier.name) }}</b
          ><b>{{ euro(tier.price) }}</b>
        </div>
      </div>
      <p class="hint" v-if="event.status === 'proposed'">
        Concertul rămâne propus până la atingerea pragului de finanțare.
      </p>
      <p v-else-if="event.status === 'cancelled'" class="problem">
        Concert anulat.
      </p>
      <p v-else class="hint">
        Concert confirmat · Pragul de finanțare a fost atins.
      </p>
      <template v-if="confirmed">
        <Button size="lg" v-if="!publicView" @click="$emit('tickets')"
          >Vezi Sleeve Tickets</Button
        >
        <Button variant="outline" @click="$emit('close')">Închide</Button>
      </template>
      <Button
        v-else
        size="lg"
        :disabled="
          busy || tier.sold >= tier.capacity || event.status === 'cancelled'
        "
        @click="$emit('confirm')"
        >{{
          busy
            ? "Se rezervă…"
            : tier.sold >= tier.capacity
              ? "Epuizat"
              : "Confirmă rezervarea"
        }}</Button
      >
    </DialogContent>
  </Dialog>
</template>
