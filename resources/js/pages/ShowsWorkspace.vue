<script setup lang="ts">
import { computed, ref, onMounted } from 'vue';
import { locale, tr } from '@/lib/i18n';
import LanguagePicker from '@/components/LanguagePicker.vue';
import { request } from '../lib/session';

type Show = {
  id: number; title: string; city: string; venue: string; date: string; kind: string; funding?: string;
  status: string; url: string | null; fixed_costs_cents: number; raised_cents: number;
  break_even: { remaining_cents: number; tickets_needed: number | null; viable: boolean };
};

const shows = ref<Show[]>([]);
const title = ref(''), city = ref(''), venue = ref(''), date = ref(''), kind = ref('confirmed'), deadline = ref('');
const fixedCosts = ref(0), perks = ref<Array<{ name: string; capacity: number }>>([]);
const tiers = ref<Array<{ name: string; section?: string; price: number; capacity: number; perk_cost?: number; perk?: number; max_per_order?: number }>>([
  { name: 'Early Bird', price: 20, capacity: 100, perk_cost: 0 },
  { name: 'General Admission', price: 25, capacity: 200, perk_cost: 0 },
  { name: 'VIP', price: 50, capacity: 50, perk_cost: 10 },
]);
const consent = ref(false), busy = ref(false), completed = ref<string | null>(null), failure = ref('');

const error = computed(() => {
  switch (failure.value) {
    case '': return '';
    case 'Event limit reached.': return tr('Event limit reached.', 'Ai atins limita de evenimente.', 'Has alcanzado el límite de eventos.', "Limite d'événements atteinte.");
    case 'Choose an upcoming event.': return tr('Choose an upcoming event.', 'Alege un eveniment viitor.', 'Elige un evento próximo.', 'Choisissez un événement à venir.');
    case 'The date field must be a date after or equal to today.': return tr('Choose today or a later date.', 'Alege ziua de azi sau o dată ulterioară.', 'Elige hoy o una fecha posterior.', "Choisissez aujourd'hui ou une date ultérieure.");
    case 'A proposed show needs its fixed costs.': return tr('A proposed show needs its fixed costs.', 'Un show propus necesită costuri fixe.', 'Un show propuesto necesita costos fijos.', 'Un spectacle proposé nécessite des coûts fixes.');
    default: return tr('Request failed.', 'Cererea a eșuat.', 'La solicitud ha fallado.', 'Échec de la requête.');
  }
});

const notice = computed(() => {
  switch (completed.value) {
    case 'create': return tr('Draft show created.', 'Schița show-ului a fost creată.', 'Borrador del show creado.', 'Brouillon du spectacle créé.');
    case 'publish': return tr('Your show page is live.', 'Pagina show-ului este publică.', 'La página de tu show está publicada.', 'La page de votre spectacle est en ligne.');
    default: return '';
  }
});

async function run(fn: () => Promise<void>) {
  if (busy.value) return;
  busy.value = true;
  failure.value = '';
  completed.value = null;
  try {
    await fn();
  } catch (e) {
    failure.value = e instanceof Error && e.message || 'unknown';
  } finally {
    busy.value = false;
  }
}

async function refresh() {
  shows.value = (await request<{ shows: Show[] }>('/api/v1/shows')).shows;
}

async function create() {
  await run(async () => {
    const data: any = {
      title: title.value, city: city.value, venue: venue.value, date: date.value,
      kind: kind.value, fixed_costs: fixedCosts.value, perks: perks.value,
      tiers: tiers.value.map(t => ({ ...t })),
    };
    if (kind.value === 'proposed') data.deadline = deadline.value;
    await request('/api/v1/shows', 'POST', data);
    title.value = ''; city.value = ''; venue.value = ''; date.value = ''; kind.value = 'confirmed';
    fixedCosts.value = 0; perks.value = []; deadline.value = '';
    await refresh();
    completed.value = 'create';
  });
}

async function publish(s: Show) {
  await run(async () => {
    await request(`/api/v1/shows/${s.id}/publish`, 'POST', { publication_consent: true });
    consent.value = false;
    await refresh();
    completed.value = 'publish';
  });
}

function share(path: string) { return new URL(path, location.origin).href; }

onMounted(() => run(refresh));
</script>

<template>
  <main class="workspace">
    <aside>
      <a class="brand" href="/">sleeve<span>.</span></a>
      <div class="rail-label">{{ tr('YOUR WORKSPACE', 'SPAȚIUL TĂU DE LUCRU', 'TU ESPACIO DE TRABAJO', 'VOTRE ESPACE DE TRAVAIL') }}</div>
      <a href="/workspace">◉ &nbsp; Studio / Jackpot / Hub</a>
      <a href="/workspace/tickets" class="active">◈ &nbsp; {{ tr('Tickets', 'Bilete', 'Entradas', 'Billets') }}</a>
      <a href="/workspace/shows">◉ &nbsp; {{ tr('Shows', 'Show-uri', 'Shows', 'Spectacles') }}</a>
      <a href="/account">◎ &nbsp; {{ tr('Account security', 'Securitatea contului', 'Seguridad de la cuenta', 'Sécurité du compte') }}</a>
    </aside>
    <div class="main">
      <header>
        <div class="top">
          <div class="eyebrow">{{ tr('TIERED SHOWS', 'SHOW-URI CU NIVELE', 'SHOWS ESCALONADOS', 'SPECTACLES PAR PALIERS') }}</div>
          <LanguagePicker />
        </div>
        <h1>{{ tr('Sell', 'Vinde', 'Vende', 'Vendre') }} <em>{{ tr('tickets.', 'bilete.', 'entradas.', 'billets.') }}</em></h1>
        <p>{{ tr('Create a tiered show, set fixed costs and perks, propose a crowdfunded event or confirm one at break-even.', 'Creează un show cu nivele, stabilește costuri fixe și beneficii, propune un eveniment cu finanțare participativă sau confirmă unul la break-even.', 'Crea un show escalonado, establece costos fijos y ventajas, propone un evento financiado colectivamente o confirma uno en punto de equilibrio.', 'Créez un spectacle par paliers, définissez les coûts fixes et les avantages, proposez un événement financé collectivement ou confirmez-en un au seuil de rentabilité.') }}</p>
      </header>
      <div v-if="error" role="alert" class="alert">{{ error }}</div>
      <div v-if="notice" role="status" class="notice">{{ notice }}</div>
      <div class="grid">
        <section class="card">
          <div class="eyebrow">01 / {{ tr('NEW SHOW', 'SHOW NOU', 'NUEVO SHOW', 'NOUVEAU SPECTACLE') }}</div>
          <h2>{{ tr('Create.', 'Creează.', 'Crea.', 'Créer.') }}</h2>
          <form @submit.prevent="create">
            <label>{{ tr('Show title', 'Titlul show-ului', 'Título del show', 'Titre du spectacle') }}
              <input v-model="title" required maxlength="180" :placeholder="tr('Your next live show', 'Următorul tău show', 'Tu próximo show', 'Votre prochain show')">
            </label>
            <label>{{ tr('City', 'Oraș', 'Ciudad', 'Ville') }}<input v-model="city" required maxlength="100"></label>
            <label>{{ tr('Venue', 'Locație', 'Recinto', 'Lieu') }}<input v-model="venue" required maxlength="180"></label>
            <label>{{ tr('Date', 'Dată', 'Fecha', 'Date') }}<input type="date" :lang="locale" v-model="date" required></label>
            <label>{{ tr('Kind', 'Fel', 'Tipo', 'Type') }}
              <select v-model="kind">
                <option value="confirmed">{{ tr('Confirmed', 'Confirmat', 'Confirmado', 'Confirmé') }}</option>
                <option value="proposed">{{ tr('Proposed (crowdfunded)', 'Propus (finanțare participativă)', 'Propuesto (financiado)', 'Proposé (collecte)') }}</option>
              </select>
            </label>
            <label v-if="kind === 'proposed'">{{ tr('Reservation deadline', 'Termen de rezervare', 'Plazo de reserva', 'Délai de réservation') }}
              <input type="date" :lang="locale" v-model="deadline" required>
            </label>
            <label>{{ tr('Fixed costs (EUR)', 'Costuri fixe (EUR)', 'Costos fijos (EUR)', 'Coûts fixes (EUR)') }}
              <input type="number" v-model.number="fixedCosts" :min="kind === 'proposed' ? 1 : 0" required>
            </label>
            <button :disabled="busy">+ {{ tr('Create draft', 'Creează o schiță', 'Crear borrador', 'Créer un brouillon') }}</button>
          </form>
        </section>
        <section class="card">
          <div class="top">
            <div>
              <div class="eyebrow">02 / {{ tr('YOUR SHOWS', 'SHOW-URILE TALE', 'TUS SHOWS', 'VOS SPECTACLES') }}</div>
              <h2>{{ tr('Live.', 'În direct.', 'En vivo.', 'En direct.') }}</h2>
            </div>
            <button class="outline" :disabled="busy" @click="run(refresh)">{{ tr('Refresh', 'Actualizează', 'Actualizar', 'Actualiser') }} ↻</button>
          </div>
          <article v-for="s in shows" :key="s.id" class="event-card">
            <div class="top">
              <div>
                <h3>{{ s.title }}</h3>
                <p><time :datetime="s.date">{{ new Date(s.date).toLocaleDateString(locale === 'en' ? 'en-GB' : locale, { day: '2-digit', month: 'short', year: 'numeric' }) }}</time> · {{ s.venue }} · {{ s.city }}</p>
              </div>
              <span class="badge">{{ s.url ? tr('● LIVE', '● PUBLICAT', '● PUBLICADO', '● EN LIGNE') : tr('DRAFT', 'SCHIȚĂ', 'BORRADOR', 'BROUILLON') }}</span>
            </div>
            <p v-if="s.kind === 'proposed'">{{ s.break_even.viable ? '✓' : '✗' }} {{ s.raised_cents / 100 | 0 }}€ / {{ s.fixed_costs_cents / 100 | 0 }}€ · {{ s.break_even.tickets_needed ?? '?' }} {{ tr('more tickets', 'mai multe bilete', 'más entradas', 'billets supplémentaires') }}</p>
            <div v-if="s.url" class="actions">
              <a :href="s.url" target="_blank" rel="noopener noreferrer">{{ tr('Open show', 'Deschide show-ul', 'Abrir show', 'Ouvrir le spectacle') }} ↗</a>
            </div>
            <input v-if="s.url" :value="share(s.url)" readonly :aria-label="tr('Public show link', 'Link public al show-ului', 'Enlace público del show', 'Lien public du spectacle')" @focus="($event.target as HTMLInputElement).select()">
            <button v-if="!s.url" :disabled="busy" @click="publish(s)">{{ tr('Publish show', 'Publică show-ul', 'Publicar show', 'Publier le spectacle') }} ↗</button>
          </article>
        </section>
      </div>
    </div>
  </main>
</template>

<style scoped>
.workspace { min-height: 100vh; display: grid; grid-template-columns: var(--rail) 1fr; background: var(--background); color: var(--navy) }
aside { position: sticky; top: 0; height: 100vh; padding: 28px 20px; display: flex; flex-direction: column; background: var(--navy); color: white; gap: 12px }
.brand { font-size: 39px; font-weight: 850; letter-spacing: -.09em; margin-bottom: 35px }
.brand span { color: var(--light-blue) }
.rail-label, .eyebrow { font-size: 10px; font-weight: 850; letter-spacing: .13em; color: var(--light-blue) }
aside a:not(.brand) { padding: 13px; border-radius: 8px; color: #c1d0e7; font-weight: 700 }
aside .active { background: #223b64; color: white !important }
.main { min-width: 0; padding: clamp(20px, 4vw, 48px); max-width: 1500px; width: 100%; margin: auto; align-self: start }
h1 { font-size: clamp(40px, 6vw, 80px); font-weight: 850; letter-spacing: -.07em; line-height: 1; margin: 12px 0 }
h1 em { font-family: Allison, cursive; font-size: 1.2em; color: var(--deep-blue); font-weight: 400; letter-spacing: 0 }
p { color: #5e738e; line-height: 1.6; margin: 8px 0 15px }
.grid { display: grid; grid-template-columns: minmax(230px, 1fr) minmax(0, 2fr); gap: 20px; align-items: start; margin-top: 30px }
.card { background: white; border: 1px solid var(--border); border-radius: 14px; padding: 24px; min-width: 0 }
.card h2 { font-size: 26px; font-weight: 850; letter-spacing: -.05em; margin: 8px 0 }
form { display: grid; gap: 12px; margin-top: 18px }
label { display: grid; gap: 6px; font-size: 12px; font-weight: 750 }
input, select { min-width: 0; width: 100%; border: 1px solid var(--input); border-radius: 8px; padding: 11px; background: white; color: var(--navy) }
button { background: var(--navy); color: white; border-radius: 8px; padding: 11px 15px; font-weight: 750; border: 1px solid var(--navy) }
button:disabled { opacity: .5; cursor: not-allowed }
.outline { background: white; color: var(--navy) }
.top { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px }
.event-card { border: 1px solid var(--border); border-radius: 8px; padding: 12px; display: grid; gap: 10px }
.badge { padding: 4px 8px; border-radius: 4px; background: var(--deep-blue); color: white; font-size: 10px; font-weight: 850 }
.actions { display: flex; gap: 8px; flex-wrap: wrap }
.actions a, .actions button { font-size: 12px; padding: 8px 12px }
</style>
