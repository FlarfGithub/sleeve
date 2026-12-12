<script setup lang="ts">
defineProps<{
  title: string;
  artist: string;
  alternate?: boolean;
  free?: boolean;
}>();
const lines = Array.from({ length: 105 }, (_, i) => {
  const t = i / 104;
  return (
    Array.from({ length: 161 }, (_, j) => {
      const a = (j * Math.PI) / 80;
      const r =
        115 + 28 * Math.sin(3 * a + 5 * t) + 13 * Math.cos(5 * a - 6 * t);
      return (
        (j ? "L" : "M") +
        (200 + r * Math.cos(a) + 95 * (t - 0.5)).toFixed(1) +
        " " +
        (194 + r * Math.sin(a) * 0.72 + 137 * (t - 0.5)).toFixed(1)
      );
    }).join("") + "Z"
  );
});
</script>
<template>
  <svg
    class="art"
    viewBox="0 0 400 400"
    :style="{ background: alternate ? '#bcccff' : '#ff5028' }"
    role="img"
    :aria-label="title"
  >
    <g
      transform="rotate(-27 200 200)"
      fill="none"
      stroke="#181714"
      stroke-width="1.2"
    >
      <path v-for="d in lines" :key="d" :d="d" />
    </g>
    <text x="19" y="39" font-size="26" font-weight="800" letter-spacing="-1.6">
      {{ artist }}
    </text>
    <text
      x="382"
      y="31"
      text-anchor="end"
      font-family="monospace"
      font-size="11"
    >
      MV—001
    </text>
    <text
      :x="free ? 382 : 17"
      :text-anchor="free ? 'end' : 'start'"
      y="380"
      font-size="57"
      font-weight="800"
      letter-spacing="-4"
    >
      {{ title }}
    </text>
  </svg>
</template>
