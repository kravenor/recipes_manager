# syntax=docker/dockerfile:1
# Reverse proxy Nginx: serve la SPA Vue buildata e inoltra /api a PHP-FPM.

FROM node:22-alpine AS build

WORKDIR /app
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci

COPY frontend/ ./
# Stessa origine del frontend: le chiamate passano dal reverse proxy.
ARG VITE_API_URL=/api
ENV VITE_API_URL=${VITE_API_URL}
RUN npm run build

FROM nginx:1.27-alpine

COPY docker/prod/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build /app/dist /usr/share/nginx/html
