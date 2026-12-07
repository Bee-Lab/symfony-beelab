FROM phpmyadmin:5.2.3-fpm AS phpmyadmin
FROM nginx:1-alpine-slim

# Install phpmyadmin
RUN --mount=from=phpmyadmin,source=/var/www/html,target=/mnt/phpmyadmin \
    set -ex; \
    mkdir -p /usr/src; \
    cp -a /mnt/phpmyadmin /usr/src/phpmyadmin; \
    find /usr/src/phpmyadmin -type f \
      ! -name '*.js' ! -name '*.css' ! -name '*.png' ! -name '*.gif' ! -name '*.ico' \
      ! -name '*.jpg' ! -name '*.jpeg' ! -name '*.html' ! -name '*.xml' ! -name '*.txt' \
      -exec truncate -s 0 {} +; \
    find /usr/src/phpmyadmin -name '*.map' -delete

COPY nginx.conf /etc/nginx/conf.d/nginx.conf
