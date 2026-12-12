<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue';
import { Music, Sparkles, Zap, ArrowRight, Play } from '@lucide/vue';

const heroRef = ref<HTMLElement>();
const scrollY = ref(0);
const videoModalOpen = ref(false);

const features = [
  {
    icon: Music,
    title: 'Studio de Lansare',
    description: 'Creează și gestionează lansările muzicale cu instrumente profesionale de mastering și distribuție.',
    color: '#fc5024'
  },
  {
    icon: Sparkles,
    title: 'Jackpot AI',
    description: 'Generează automat variante A/B optimizate pentru social media cu inteligență artificială.',
    color: '#00d4aa'
  },
  {
    icon: Zap,
    title: 'Analytics în Timp Real',
    description: 'Urmărește performanța fiecărei variante și optimizează-ți strategia de promovare.',
    color: '#ffd60a'
  }
];

const stats = [
  { value: '50K+', label: 'Artiști activi' },
  { value: '2M+', label: 'Fani conectați' },
  { value: '99.9%', label: 'Uptime' },
  { value: '<100ms', label: 'Latență' }
];

onMounted(() => {
  window.addEventListener('scroll', handleScroll);
});

onUnmounted(() => {
  window.removeEventListener('scroll', handleScroll);
});

function handleScroll() {
  scrollY.value = window.scrollY;
}

function openVideoModal() {
  videoModalOpen.value = true;
}

function closeVideoModal() {
  videoModalOpen.value = false;
}
</script>

<template>
  <div class="landing">
    <!-- Hero Section with 3D Animation -->
    <section class="hero" ref="heroRef">
      <div class="hero-background">
        <canvas id="hero-canvas"></canvas>
      </div>

      <div class="hero-content">
        <div class="hero-badge">
          <Sparkles :size="16" />
          <span>Noul mod de a lansa muzică</span>
        </div>

        <h1 class="hero-title">
          Transformă-ți muzica<br />
          în <span class="gradient-text">experiențe virale</span>
        </h1>

        <p class="hero-subtitle">
          Platformă all-in-one pentru artiști: studio de lansare, marketing AI,
          ticketing și analytics. Totul într-un singur loc.
        </p>

        <div class="hero-actions">
          <button class="btn-primary" @click="$emit('navigate', 'register')">
            Începe gratuit
            <ArrowRight :size="20" />
          </button>
          <button class="btn-secondary" @click="openVideoModal">
            <Play :size="20" />
            Vizionează demo
          </button>
        </div>

        <div class="hero-stats">
          <div v-for="stat in stats" :key="stat.label" class="stat">
            <div class="stat-value">{{ stat.value }}</div>
            <div class="stat-label">{{ stat.label }}</div>
          </div>
        </div>
      </div>

      <div class="hero-visual">
        <div class="floating-card card-1" :style="{ transform: `translateY(${scrollY * -0.1}px)` }">
          <div class="card-content">
            <div class="waveform"></div>
            <div class="card-label">Master Audio</div>
          </div>
        </div>

        <div class="floating-card card-2" :style="{ transform: `translateY(${scrollY * -0.15}px)` }">
          <div class="card-content">
            <div class="analytics-chart"></div>
            <div class="card-label">+127% Engagement</div>
          </div>
        </div>

        <div class="floating-card card-3" :style="{ transform: `translateY(${scrollY * -0.08}px)` }">
          <div class="card-content">
            <div class="phone-mockup"></div>
            <div class="card-label">Varianta A</div>
          </div>
        </div>
      </div>
    </section>

    <!-- Features Section -->
    <section class="features">
      <div class="container">
        <div class="section-header">
          <h2>Tot ce ai nevoie pentru o lansare de succes</h2>
          <p>Instrumente profesionale pensate pentru artiști moderni</p>
        </div>

        <div class="features-grid">
          <div
            v-for="(feature, index) in features"
            :key="index"
            class="feature-card"
            :style="{ '--accent-color': feature.color }"
          >
            <div class="feature-icon">
              <component :is="feature.icon" :size="32" />
            </div>
            <h3>{{ feature.title }}</h3>
            <p>{{ feature.description }}</p>
            <button class="feature-link">
              Află mai multe <ArrowRight :size="16" />
            </button>
          </div>
        </div>
      </div>
    </section>

    <!-- How It Works -->
    <section class="how-it-works">
      <div class="container">
        <div class="section-header">
          <h2>Simplu. Rapid. Eficient.</h2>
          <p>De la upload la lansare în câțiva pași</p>
        </div>

        <div class="steps">
          <div class="step">
            <div class="step-number">01</div>
            <h3>Încarcă piesa</h3>
            <p>Drag & drop pentru audio și cover art. Procesare automată de metadata.</p>
          </div>

          <div class="step-connector"></div>

          <div class="step">
            <div class="step-number">02</div>
            <h3>AI generează variante</h3>
            <p>Jackpot AI creează multiple versiuni optimizate pentru platformele sociale.</p>
          </div>

          <div class="step-connector"></div>

          <div class="step">
            <div class="step-number">03</div>
            <h3>Testează și optimizează</h3>
            <p>Analytics în timp real îți arată ce variante funcționează cel mai bine.</p>
          </div>

          <div class="step-connector"></div>

          <div class="step">
            <div class="step-number">04</div>
            <h3>Lansează și crește</h3>
            <p>Distribuie automat pe toate platformele și urmărește rezultatele.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Social Proof -->
    <section class="social-proof">
      <div class="container">
        <h2>Artiști care au crescut cu Sleeve</h2>

        <div class="testimonials">
          <div class="testimonial">
            <div class="testimonial-content">
              "Sleeve mi-a transformat complet modul în care lansez muzică.
              Variantele AI au generat de 3x mai multe streamuri decât metodele tradiționale."
            </div>
            <div class="testimonial-author">
              <div class="author-avatar">MV</div>
              <div>
                <div class="author-name">Maria Vlad</div>
                <div class="author-role">Artist Independent</div>
              </div>
            </div>
          </div>

          <div class="testimonial">
            <div class="testimonial-content">
              "Analytics-ul din Sleeve îmi permite să înțeleg exact ce rezonează cu fanii mei.
              E ca și cum aș avea un marketing manager 24/7."
            </div>
            <div class="testimonial-author">
              <div class="author-avatar">AP</div>
              <div>
                <div class="author-name">Alex Popescu</div>
                <div class="author-role">Producer & DJ</div>
              </div>
            </div>
          </div>

          <div class="testimonial">
            <div class="testimonial-content">
              "Prima lansare cu Jackpot AI a ajuns la 100K views în primele 48h.
              Nu m-aș fi gândit niciodată la acel hook pentru intro."
            </div>
            <div class="testimonial-author">
              <div class="author-avatar">IC</div>
              <div>
                <div class="author-name">Ioana Constantin</div>
                <div class="author-role">Singer-Songwriter</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- CTA Section -->
    <section class="cta">
      <div class="container">
        <div class="cta-content">
          <h2>Gata să îți lansezi următorul hit?</h2>
          <p>Înregistrează-te gratuit și primești 3 luni de acces la toate features premium.</p>
          <button class="btn-primary large" @click="$emit('navigate', 'register')">
            Începe gratuit
            <ArrowRight :size="24" />
          </button>
          <p class="cta-note">Nu este necesar card bancar · Anulare oricând</p>
        </div>
      </div>
    </section>

    <!-- Video Modal -->
    <Teleport to="body">
      <div v-if="videoModalOpen" class="modal-overlay" @click="closeVideoModal">
        <div class="modal-content" @click.stop>
          <button class="modal-close" @click="closeVideoModal">×</button>
          <div class="video-wrapper">
            <iframe
              width="100%"
              height="100%"
              src="https://www.youtube.com/embed/dQw4w9WgXcQ"
              frameborder="0"
              allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
              allowfullscreen
            ></iframe>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<style scoped>
.landing {
  min-height: 100vh;
  background: linear-gradient(180deg, #0a0a0a 0%, #1a1a1a 100%);
  color: #fff;
}

/* Hero Section */
.hero {
  position: relative;
  min-height: 100vh;
  display: flex;
  align-items: center;
  overflow: hidden;
  padding: 0 2rem;
}

.hero-background {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  z-index: 0;
}

#hero-canvas {
  width: 100%;
  height: 100%;
}

.hero-content {
  position: relative;
  z-index: 2;
  max-width: 600px;
}

.hero-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.5rem 1rem;
  background: rgba(252, 80, 36, 0.1);
  border: 1px solid rgba(252, 80, 36, 0.3);
  border-radius: 100px;
  font-size: 0.875rem;
  margin-bottom: 2rem;
  color: #fc5024;
}

.hero-title {
  font-size: clamp(2.5rem, 6vw, 5rem);
  font-weight: 800;
  line-height: 1.1;
  margin-bottom: 1.5rem;
  letter-spacing: -0.02em;
}

.gradient-text {
  background: linear-gradient(135deg, #fc5024 0%, #ffd60a 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.hero-subtitle {
  font-size: 1.25rem;
  line-height: 1.6;
  color: rgba(255, 255, 255, 0.7);
  margin-bottom: 2.5rem;
  max-width: 540px;
}

.hero-actions {
  display: flex;
  gap: 1rem;
  flex-wrap: wrap;
  margin-bottom: 4rem;
}

.btn-primary, .btn-secondary {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 1rem 2rem;
  font-size: 1.125rem;
  font-weight: 600;
  border-radius: 12px;
  cursor: pointer;
  transition: all 0.2s;
  border: none;
}

.btn-primary {
  background: #fc5024;
  color: white;
}

.btn-primary:hover {
  background: #e04420;
  transform: translateY(-2px);
  box-shadow: 0 8px 24px rgba(252, 80, 36, 0.4);
}

.btn-secondary {
  background: rgba(255, 255, 255, 0.1);
  color: white;
  border: 1px solid rgba(255, 255, 255, 0.2);
}

.btn-secondary:hover {
  background: rgba(255, 255, 255, 0.15);
}

.hero-stats {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
  gap: 2rem;
  padding: 2rem 0;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.stat-value {
  font-size: 2rem;
  font-weight: 700;
  color: #fc5024;
  margin-bottom: 0.25rem;
}

.stat-label {
  font-size: 0.875rem;
  color: rgba(255, 255, 255, 0.5);
}

.hero-visual {
  position: absolute;
  right: 5%;
  top: 50%;
  transform: translateY(-50%);
  width: 500px;
  height: 600px;
  pointer-events: none;
}

.floating-card {
  position: absolute;
  background: rgba(255, 255, 255, 0.05);
  backdrop-filter: blur(20px);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 16px;
  padding: 1.5rem;
  transition: transform 0.3s ease-out;
}

.card-1 {
  top: 10%;
  left: 0;
  width: 280px;
}

.card-2 {
  top: 40%;
  right: 0;
  width: 240px;
}

.card-3 {
  bottom: 10%;
  left: 20%;
  width: 200px;
}

/* Features Section */
.features {
  padding: 8rem 2rem;
  background: #0a0a0a;
}

.container {
  max-width: 1200px;
  margin: 0 auto;
}

.section-header {
  text-align: center;
  margin-bottom: 4rem;
}

.section-header h2 {
  font-size: 3rem;
  font-weight: 700;
  margin-bottom: 1rem;
}

.section-header p {
  font-size: 1.25rem;
  color: rgba(255, 255, 255, 0.6);
}

.features-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 2rem;
}

.feature-card {
  padding: 2.5rem;
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 20px;
  transition: all 0.3s;
}

.feature-card:hover {
  background: rgba(255, 255, 255, 0.05);
  border-color: var(--accent-color);
  transform: translateY(-4px);
}

.feature-icon {
  width: 64px;
  height: 64px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--accent-color);
  border-radius: 16px;
  margin-bottom: 1.5rem;
  color: white;
}

.feature-card h3 {
  font-size: 1.5rem;
  margin-bottom: 1rem;
}

.feature-card p {
  color: rgba(255, 255, 255, 0.7);
  line-height: 1.6;
  margin-bottom: 1.5rem;
}

.feature-link {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  color: var(--accent-color);
  background: none;
  border: none;
  font-weight: 600;
  cursor: pointer;
  padding: 0;
}

/* How It Works */
.how-it-works {
  padding: 8rem 2rem;
  background: linear-gradient(180deg, #0a0a0a 0%, #1a1a1a 100%);
}

.steps {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 2rem;
  position: relative;
}

.step {
  text-align: center;
  padding: 2rem;
}

.step-number {
  width: 64px;
  height: 64px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, #fc5024 0%, #ffd60a 100%);
  border-radius: 50%;
  font-size: 1.5rem;
  font-weight: 700;
  margin: 0 auto 1.5rem;
}

.step h3 {
  font-size: 1.25rem;
  margin-bottom: 0.75rem;
}

.step p {
  color: rgba(255, 255, 255, 0.6);
  line-height: 1.6;
}

/* Social Proof */
.social-proof {
  padding: 8rem 2rem;
  background: #0a0a0a;
}

.testimonials {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 2rem;
  margin-top: 4rem;
}

.testimonial {
  padding: 2rem;
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 20px;
}

.testimonial-content {
  font-size: 1.125rem;
  line-height: 1.6;
  color: rgba(255, 255, 255, 0.9);
  margin-bottom: 1.5rem;
}

.testimonial-author {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.author-avatar {
  width: 48px;
  height: 48px;
  border-radius: 50%;
  background: linear-gradient(135deg, #fc5024 0%, #ffd60a 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
}

.author-name {
  font-weight: 600;
  margin-bottom: 0.25rem;
}

.author-role {
  font-size: 0.875rem;
  color: rgba(255, 255, 255, 0.5);
}

/* CTA Section */
.cta {
  padding: 8rem 2rem;
  background: linear-gradient(135deg, #fc5024 0%, #ffd60a 100%);
}

.cta-content {
  text-align: center;
  max-width: 600px;
  margin: 0 auto;
}

.cta-content h2 {
  font-size: 3rem;
  font-weight: 700;
  margin-bottom: 1rem;
  color: #000;
}

.cta-content p {
  font-size: 1.25rem;
  color: rgba(0, 0, 0, 0.7);
  margin-bottom: 2rem;
}

.btn-primary.large {
  padding: 1.25rem 2.5rem;
  font-size: 1.25rem;
  background: #000;
  color: white;
}

.btn-primary.large:hover {
  background: #1a1a1a;
  box-shadow: 0 12px 32px rgba(0, 0, 0, 0.3);
}

.cta-note {
  margin-top: 1rem;
  font-size: 0.875rem;
  color: rgba(0, 0, 0, 0.6);
}

/* Modal */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.9);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}

.modal-content {
  position: relative;
  width: 90%;
  max-width: 1000px;
  background: #1a1a1a;
  border-radius: 20px;
  overflow: hidden;
}

.modal-close {
  position: absolute;
  top: 1rem;
  right: 1rem;
  width: 40px;
  height: 40px;
  background: rgba(255, 255, 255, 0.1);
  border: none;
  border-radius: 50%;
  color: white;
  font-size: 2rem;
  cursor: pointer;
  z-index: 10;
  line-height: 1;
}

.video-wrapper {
  position: relative;
  padding-bottom: 56.25%;
  height: 0;
}

.video-wrapper iframe {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
}

@media (max-width: 768px) {
  .hero-visual {
    display: none;
  }

  .hero {
    min-height: auto;
    padding: 4rem 1rem;
  }

  .section-header h2 {
    font-size: 2rem;
  }

  .features, .how-it-works, .social-proof {
    padding: 4rem 1rem;
  }
}
</style>
