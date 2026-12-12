<script setup lang="ts">
import { onMounted, onBeforeUnmount, ref } from 'vue';
import { apiClient } from '../../api/apiClient';
import { loadCaptcha } from '../../api/hcaptcha';

const token = defineModel<string>({ required: true });
const container = ref<HTMLElement>();
const error = ref('');
const loading = ref(false);
let widget: string | undefined;
let disposed = false;
function remove() {
  if (widget !== undefined) window.hcaptcha?.remove(widget);
  widget = undefined;
}
async function render() {
  remove();
  token.value = error.value = '';
  loading.value = true;
  try {
    const { site_key } = await apiClient.captcha();
    if (disposed) return;
    const sdk = await loadCaptcha();
    if (!container.value || disposed) return;
    widget = sdk.render(container.value, {
      sitekey: site_key,
      size: container.value.clientWidth < 310 ? 'compact' : 'normal',
      callback: value => { token.value = value; error.value = ''; },
      'expired-callback': () => { token.value = ''; },
      'error-callback': () => { token.value = ''; error.value = 'Verificarea hCaptcha a eșuat.'; },
    });
  } catch (e) { error.value = e instanceof Error ? e.message : 'hCaptcha indisponibil.'; }
  finally { loading.value = false; }
}
onMounted(render);
onBeforeUnmount(() => { disposed = true; remove(); });
</script>
<template>
  <div ref="container"></div>
  <p v-if="loading">Se încarcă hCaptcha…</p>
  <p v-if="error" role="alert">{{ error }}</p>
  <button v-if="error" type="button" @click="render">Reîncearcă verificarea</button>
</template>
