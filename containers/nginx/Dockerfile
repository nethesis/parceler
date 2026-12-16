FROM nginx:1.31.11-alpine AS development
WORKDIR /var/www/html
# php's www-data group, to read the snapshots served through X-Accel-Redirect
ARG GID=82
RUN (getent group "$GID" > /dev/null || addgroup -S -g "$GID" php) \
    && addgroup nginx "$(getent group "$GID" | cut -d: -f1)"
COPY containers/nginx/config /etc/nginx
ADD --chmod=755 \
    --checksum=sha256:206a8f9b2177703fc5aa924d85ad6c72e82413e2d09635b4c9c82a1b65b5b3d5 \
    https://github.com/eficode/wait-for/releases/download/v2.2.4/wait-for /usr/local/bin/wait-for
COPY --chmod=777 containers/nginx/90-wait-fpm.sh /docker-entrypoint.d/90-wait-fpm.sh
COPY public ./public
HEALTHCHECK CMD curl --fail --silent --output /dev/null http://localhost/status

FROM development AS production
COPY --from=assets /app/public/build ./public/build
