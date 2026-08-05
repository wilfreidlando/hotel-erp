# syntax=docker/dockerfile:1.7
# =============================================================================
# Hotel ERP Web — Next.js 16 (App Router)
# =============================================================================
# Image qui sert de base pour :
#   - cpf_web       (CMD par défaut = next start — production)
#   - cpf_dev_web   (CMD surchargé = next dev — dev server)
#   - cpf_local_web (CMD surchargé = next dev — local hot-reload)
#
# En dev : on n'a PAS besoin de `next build` (next dev compile à la
# volée). En prod on utilise `next start` après un build séparé.
# On garde donc l'image minimaliste : deps installées, code source
# prêt à être servi.
# =============================================================================

FROM node:20-alpine AS app

WORKDIR /app

# libc6-compat pour certains modules natifs (wa-sqlite, sharp).
RUN apk add --no-cache libc6-compat tini

ENV NODE_ENV=production \
    NEXT_TELEMETRY_DISABLED=1 \
    PORT=3000 \
    HOSTNAME=0.0.0.0

# Workspace complet + node_modules (depuis le sous-projet web)
COPY hotel-erp-web/package.json hotel-erp-web/package-lock.json ./
COPY hotel-erp-web/apps ./apps
COPY hotel-erp-web/packages ./packages
COPY hotel-erp-web/turbo.json hotel-erp-web/tsconfig.base.json ./

# `prepare` est un lifecycle hook npm qui s'exécute même avec
# --ignore-scripts (pour l'intégration git hooks). On neutralise
# la directive `"prepare": "husky"` du package.json de l'app avant
# npm ci — `husky` n'a aucun sens dans une image Docker.
RUN sed -i 's/"prepare": "husky"/"prepare": ""/' apps/app/package.json \
    && npm ci --no-audit --no-fund --ignore-scripts

# User non-root (uid 1001 = nextjs)
RUN addgroup --system --gid 1001 nodejs \
    && adduser  --system --uid 1001 --ingroup nodejs nextjs \
    && chown -R nextjs:nodejs /app

USER nextjs

EXPOSE 3000

ENTRYPOINT ["/sbin/tini", "--"]

# CMD par défaut : `next start` (production). Dev override via
# docker-compose.dev.yml → `next dev --hostname 0.0.0.0`.
CMD ["npx", "next", "start", "--port", "3000", "--hostname", "0.0.0.0"]