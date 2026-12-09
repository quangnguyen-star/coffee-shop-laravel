# syntax=docker/dockerfile:1
# coffee-shop-laravel-bukr — static site served by nginx on $PORT. Builds with `npm run build` into dist/ when a
# package.json exists; otherwise the repo root IS the site.
FROM node:20-alpine AS build
WORKDIR /app
COPY . .
# The org's private registries (FLEET_NPMRC), mounted for the install only — never a layer.
RUN --mount=type=secret,id=npmrc,required=false export npm_config_userconfig=/run/secrets/npmrc; \
    if [ -f package.json ]; then corepack enable && \
      (if [ -f pnpm-lock.yaml ]; then pnpm install --frozen-lockfile && pnpm run build; \
       elif [ -f yarn.lock ]; then yarn install --frozen-lockfile && yarn build; \
       else npm ci && npm run build; fi) && \
      (test -d dist || test -d build || test -d out) && \
      mv -f $(ls -d dist build out 2>/dev/null | head -1) /site; \
    else mkdir -p /site && cp -r . /site; fi

FROM nginxinc/nginx-unprivileged:1.27-alpine AS runtime
ENV PORT=8080
COPY --from=build /site /usr/share/nginx/html
# Listen on $PORT: the unprivileged image templates default.conf from /etc/nginx/templates.
RUN printf 'server {\n  listen ${PORT};\n  root /usr/share/nginx/html;\n  location / { try_files $uri $uri/ /index.html; }\n}\n' \
    > /etc/nginx/templates/default.conf.template
EXPOSE 8080
