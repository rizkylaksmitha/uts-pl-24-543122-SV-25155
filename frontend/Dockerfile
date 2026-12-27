# Stage 1: build aplikasi Vue.js
FROM node:24.24.0-alpine3.25 AS build-stage
WORKDIR /app
COPY package*.json ./
RUN npm ci
COPY . .
# Alamat API relatif: Nginx yang meneruskan /api ke backend.
ARG VITE_API_BASE_URL=/api
ENV VITE_API_BASE_URL=$VITE_API_BASE_URL
RUN npm run build

# Stage 2: sajikan dengan Nginx versi non-root (port 8080)
FROM nginx/nginx-unprivileged:1.30.9-alpine3.24
USER root
# Memasang tambalan yang terbit setelah image dasar dibuat.
RUN apk upgrade --no-cache
USER nginx

COPY --from=build-stage /app/dist /usr/share/nginx/html
COPY nginx.conf /etc/nginx/conf.d/default.conf
EXPOSE 8080
CMD ["nginx", "-g", "daemon off;"]