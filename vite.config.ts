import { defineConfig } from "vite"
import vue from "@vitejs/plugin-vue"
import path from "path"

export default defineConfig({
  plugins: [vue()],
  build: {
    outDir: "dist",
    emptyOutDir: true,
    lib: {
      entry: path.resolve("resources/js/main.ts"),
      name: "QuotesPackage",
      fileName: "quotes-package",
      formats: ["umd"],
    },
    rollupOptions: {
      external: ["vue"],
      output: {
        globals: {
          vue: "Vue",
        },
        assetFileNames: (chunkInfo) => {
          if (chunkInfo.name === "style.css") {
            return "quotes-package.css"
          }
          return chunkInfo.name || "assets/[name][extname]"
        },
      },
    },
  },
  resolve: {
    alias: {
      "@": path.resolve("resources/js"),
    },
  },
})
