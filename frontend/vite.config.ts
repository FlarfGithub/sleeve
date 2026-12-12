import { defineConfig } from "vite";
import vue from "@vitejs/plugin-vue";
import tailwind from "@tailwindcss/vite";
import { resolve } from "node:path";

export default defineConfig(({ mode }) => ({
  plugins: [vue(), tailwind()],
  resolve: { alias: { "@": resolve("src") } },
  server: {
    fs: { allow: [resolve("."), resolve("../contracts")] },
    proxy: Object.fromEntries(
      ["/api", "/album-demo", "/jackpot-demo", "/storage/", "/r/", "/fan/"].map(
        (prefix) => [prefix, process.env.SLEEVE_API || "http://127.0.0.1:8000"],
      ),
    ),
  },
  ...(mode === "inertia"
    ? {
        base: "/build/",
        build: {
          outDir: "../backend/public/build",
          emptyOutDir: true,
          manifest: "manifest.json",
          rollupOptions: { input: "src/inertia.ts" },
        },
      }
    : {}),
}));
