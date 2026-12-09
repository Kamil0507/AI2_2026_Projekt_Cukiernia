# Frontend: Angular. Stage "dev" to serwer deweloperski z przeladowaniem,
# stage "prod" to statyczny build podany przez nginx (uzywany na demonstracji).
FROM node:22-alpine AS dev
WORKDIR /app
COPY frontend/package*.json ./
RUN npm ci
COPY frontend/ ./
EXPOSE 4200
# --poll: bind mount na Windowsie nie wysyla zdarzen inotify.
CMD ["npm", "run", "start", "--", "--host", "0.0.0.0", "--port", "4200", "--poll", "2000"]

FROM dev AS build
RUN npm run build

FROM nginx:alpine AS prod
COPY docker/web/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build /app/dist/frontend/browser /usr/share/nginx/html
EXPOSE 80
