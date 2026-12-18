import react from "@vitejs/plugin-react";
import { defineConfig, loadEnv } from "vite";

// El token de Finanzas nunca llega al navegador: el proxy lo inyecta al reenviar /api al backend (127.0.0.1:8020).
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), "");
  return {
    plugins: [
      react(),
      {
        name: "local-api-origin",
        configureServer(server) {
          server.middlewares.use((req, res, next) => {
            // Solo esta máquina y la red de Tailscale (100.64.0.0/10); nadie más en el wifi de la casa.
            const ip = (req.socket.remoteAddress ?? "").replace(/^::ffff:/, "");
            const [a, b] = ip.split(".").map(Number);
            const allowed = ip === "127.0.0.1" || ip === "::1" || (a === 100 && b >= 64 && b <= 127);
            if (!allowed) {
              res.statusCode = 403;
              res.end("Forbidden");
              return;
            }
            if (!req.url?.startsWith("/api/")) return next();
            const origin = req.headers.origin;
            const crossSite = req.headers["sec-fetch-site"] === "cross-site";
            let invalidOrigin = false;
            try {
              invalidOrigin = !!origin && new URL(origin).host !== req.headers.host;
            } catch {
              invalidOrigin = true;
            }
            if (crossSite || invalidOrigin) {
              res.statusCode = 403;
              res.end("Forbidden");
              return;
            }
            if (!["GET", "HEAD"].includes(req.method ?? "") && !req.headers["content-type"]?.startsWith("application/json")) {
              res.statusCode = 415;
              res.end("JSON required");
              return;
            }
            next();
          });
        },
      },
    ],
    server: {
      // Si la publicas con Tailscale Serve u otro dominio, ponlo en VITE_ALLOWED_HOSTS (separados por comas).
      allowedHosts: (env.VITE_ALLOWED_HOSTS ?? "").split(",").map((h) => h.trim()).filter(Boolean),
      hmr: false,
      proxy: {
        "/api": {
          target: env.FINANZAS_API_TARGET || "http://127.0.0.1:8020",
          changeOrigin: true,
          configure(proxy) {
            proxy.on("proxyReq", (proxyReq) => {
              proxyReq.setHeader("X-Finanzas-Token", env.FINANZAS_LOCAL_TOKEN ?? "");
            });
          },
        },
      },
    },
  };
});
