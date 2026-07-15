# =============================================================================
# Hotel ERP Web — Next.js 15 / Node.js dev runtime.
# =============================================================================

FROM node:20-alpine

WORKDIR /app

# Install pnpm
RUN npm install -g pnpm@9.12.0

# Copy workspace files
COPY package.json pnpm-workspace.yaml turbo.json pnpm-lock.yaml ./
COPY apps ./apps
COPY packages ./packages

# Install dependencies (portable — works whether or not host mounts node_modules)
# Use --no-frozen-lockfile so a transient npm registry failure does not
# block the build (lockfile may drift slightly, but a real install
# is still produced).
RUN pnpm install --no-frozen-lockfile || pnpm install --no-frozen-lockfile || pnpm install --no-frozen-lockfile

EXPOSE 3000

# Run turbo via pnpm. Use sh -c so we can cd into the workspace if needed.
CMD ["pnpm", "dev"]
