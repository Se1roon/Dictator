FROM nginx:stable-alpine

# openssl creates the development certificate on first start
RUN apk add --no-cache openssl

# The official image fills ${...} in templates from environment variables (see NGINX_ENVSUBST_FILTER)
COPY docker/nginx/nginx.conf.template /etc/nginx/templates/default.conf.template
COPY --chmod=755 docker/nginx/generate-cert.sh /docker-entrypoint.d/05-generate-cert.sh
WORKDIR /dictator
