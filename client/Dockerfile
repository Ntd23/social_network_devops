# Stage 1: Builder (Biên dịch code Nuxt 3)
FROM node:23-slim as builder
WORKDIR /app

RUN corepack enable && corepack prepare pnpm@latest --activate

COPY package.json pnpm-lock.yaml pnpm-workspace.yaml ./
RUN pnpm install --frozen-lockfile

COPY . .
RUN node --check realtime/notification-server.mjs \
 && pnpm run test:content-audience \
 && pnpm run test:group-call:contract \
 && pnpm run test:points-transfer:contract \
 && NODE_OPTIONS="--max-old-space-size=4608" pnpm exec nuxt build

# Stage 2: Runner (Chạy thực tế - Nhẹ và Bảo mật)
FROM node:23-slim as runner
WORKDIR /app
ENV NODE_ENV=production

RUN apt-get update && apt-get install -y --no-install-recommends wget ca-certificates \
 && rm -rf /var/lib/apt/lists/* \
 && npm install --omit=dev --no-audit --no-fund socket.io@4.8.3 \
 && chown -R node:node /app
 
COPY --from=builder --chown=node:node /app/.output ./.output
COPY --from=builder --chown=node:node /app/realtime ./realtime

USER node
EXPOSE 3000 3015
CMD ["node", "./.output/server/index.mjs"]