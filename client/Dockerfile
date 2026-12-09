# Stage 1: Builder (Biên dịch code Nuxt 3)
FROM node:23-alpine as builder
WORKDIR /app

RUN corepack enable && corepack prepare pnpm@latest --activate

COPY package.json pnpm-lock.yaml pnpm-workspace.yaml ./
RUN pnpm install --frozen-lockfile

COPY . .
RUN NODE_OPTIONS="--max-old-space-size=4608 --dns-result-order=ipv4first --no-network-family-autoselection" pnpm exec nuxt build

# Stage 2: Runner (Chạy thực tế - Nhẹ và Bảo mật)
FROM node:23-alpine as runner
WORKDIR /app
ENV NODE_ENV=production

COPY --from=builder --chown=node:node /app/.output ./.output
COPY --from=builder --chown=node:node /app/realtime ./realtime
COPY --from=builder --chown=node:node /app/node_modules ./node_modules
COPY --from=builder --chown=node:node /app/package.json ./package.json

USER node
EXPOSE 3000 3015
CMD ["node", "./.output/server/index.mjs"]