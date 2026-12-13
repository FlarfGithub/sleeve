const copy = {
  en: {
    eyebrow: 'SLEEVE STUDIO · DESKTOP',
    headlineFirst: 'Your music.',
    headlineSecond: 'Your move.',
    intro: 'Choose how you want to get started. Open your private workspace or explore Sleeve offline.',
    workspaceTitle: 'Open your workspace',
    workspaceDescription: 'Sign in to manage releases, artwork, campaigns and live shows.',
    workspaceAction: 'Open Studio',
    demoTitle: 'Try the offline demo',
    demoDescription: 'Explore a sample workspace without signing in or connecting to the internet.',
    demoAction: 'Launch Offline Demo',
    footer: 'You can switch between online and offline mode from the Sleeve menu at any time.',
    language: 'Language',
    getStarted: 'Get started',
  },
  ro: {
    eyebrow: 'SLEEVE STUDIO · DESKTOP',
    headlineFirst: 'Muzica ta.',
    headlineSecond: 'Tu decizi.',
    intro: 'Alege cum vrei să începi. Deschide spațiul tău de lucru sau explorează Sleeve offline.',
    workspaceTitle: 'Deschide spațiul de lucru',
    workspaceDescription: 'Autentifică-te pentru a gestiona lansări, coperte, campanii și concerte.',
    workspaceAction: 'Deschide Studio',
    demoTitle: 'Încearcă demo-ul offline',
    demoDescription: 'Explorează un spațiu de lucru demonstrativ, fără autentificare sau conexiune la internet.',
    demoAction: 'Pornește demo-ul offline',
    footer: 'Poți schimba oricând între modul online și offline din meniul Sleeve.',
    language: 'Limba',
    getStarted: 'Începe',
  },
  es: {
    eyebrow: 'SLEEVE STUDIO · ESCRITORIO',
    headlineFirst: 'Tu música.',
    headlineSecond: 'Tú decides.',
    intro: 'Elige cómo quieres empezar. Abre tu espacio de trabajo privado o explora Sleeve sin conexión.',
    workspaceTitle: 'Abre tu espacio de trabajo',
    workspaceDescription: 'Inicia sesión para gestionar lanzamientos, portadas, campañas y conciertos.',
    workspaceAction: 'Abrir Studio',
    demoTitle: 'Prueba la demo sin conexión',
    demoDescription: 'Explora un espacio de trabajo de ejemplo sin iniciar sesión ni conectarte a internet.',
    demoAction: 'Iniciar demo sin conexión',
    footer: 'Puedes cambiar entre los modos conectado y sin conexión desde el menú de Sleeve.',
    language: 'Idioma',
    getStarted: 'Empezar',
  },
  fr: {
    eyebrow: 'SLEEVE STUDIO · BUREAU',
    headlineFirst: 'Ta musique.',
    headlineSecond: 'À toi de jouer.',
    intro: 'Choisis par où commencer. Ouvre ton espace privé ou découvre Sleeve hors ligne.',
    workspaceTitle: 'Ouvrir ton espace de travail',
    workspaceDescription: 'Connecte-toi pour gérer tes sorties, pochettes, campagnes et concerts.',
    workspaceAction: 'Ouvrir Studio',
    demoTitle: 'Essayer la démo hors ligne',
    demoDescription: 'Découvre un espace de travail de démonstration sans connexion ni compte.',
    demoAction: 'Lancer la démo hors ligne',
    footer: 'Tu peux passer du mode en ligne au mode hors ligne depuis le menu Sleeve.',
    language: 'Langue',
    getStarted: 'Commencer',
  },
};

const language = document.querySelector('#language');
const preferred = navigator.languages
  .map((value) => value.slice(0, 2).toLowerCase())
  .find((value) => Object.hasOwn(copy, value)) || 'en';

function setLanguage(code) {
  const messages = copy[code] || copy.en;
  document.documentElement.lang = code;
  document.querySelectorAll('[data-i18n]').forEach((element) => {
    element.textContent = messages[element.dataset.i18n] || copy.en[element.dataset.i18n];
  });
  language.setAttribute('aria-label', messages.language);
  document.querySelector('.choices').setAttribute('aria-label', messages.getStarted);
}

language.value = preferred;
setLanguage(preferred);
language.addEventListener('change', () => setLanguage(language.value));
