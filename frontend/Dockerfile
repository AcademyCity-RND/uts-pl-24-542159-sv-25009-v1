# ==========================================
# Multi-Stage Dockerfile Frontend — JejakBarang
# Stage 1: Build Aset Statis (Node 22.24.0 Alpine 3.25 & pnpm)
# ==========================================
FROM node:22.24.0-alpine3.25 AS builder

WORKDIR /app

# Aktifkan pnpm via corepack
RUN corepack enable && corepack prepare pnpm@11.5.1 --activate

# Copy manifest dependensi
COPY package.json pnpm-lock.yaml pnpm-workspace.yaml* ./

# Install dependensi
RUN pnpm install --frozen-lockfile

# Copy seluruh source code
COPY . .

# Arahkan API & storage melalui reverse proxy Nginx (/api & /storage)
ARG VITE_API_URL=/api
ARG VITE_STORAGE_URL=/storage
ENV VITE_API_URL=${VITE_API_URL}
ENV VITE_STORAGE_URL=${VITE_STORAGE_URL}

# Build production bundle
RUN pnpm run build

# ==========================================
# Stage 2: Web Server Ringan Non-Root (Nginx 1.30.9 Alpine)
# ==========================================
FROM nginx:1.30.9-alpine

# Hapus konfigurasi default, tambal busybox Alpine, dan siapkan Nginx non-root pada port 8080
RUN apk upgrade --no-cache busybox busybox-binsh ssl_client \
    && rm -rf /etc/nginx/conf.d/default.conf \
    && sed -i 's/^user\s\+nginx;/# user nginx;/' /etc/nginx/nginx.conf \
    && sed -i 's|/run/nginx.pid|/tmp/nginx.pid|' /etc/nginx/nginx.conf \
    && mkdir -p /var/cache/nginx /tmp/nginx \
    && chown -R nginx:nginx /var/cache/nginx /var/log/nginx /etc/nginx/conf.d /usr/share/nginx/html /tmp/nginx

# Salin konfigurasi kustom Nginx dengan kepemilikan non-root
COPY --chown=nginx:nginx nginx.conf /etc/nginx/conf.d/default.conf

# Salin aset hasil build dari Stage 1 dengan kepemilikan non-root
COPY --from=builder --chown=nginx:nginx /app/dist /usr/share/nginx/html

USER nginx

EXPOSE 8080

CMD ["nginx", "-g", "daemon off;"]
