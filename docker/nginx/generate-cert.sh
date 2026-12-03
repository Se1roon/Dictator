#!/bin/sh
# Runs before nginx starts (from /docker-entrypoint.d). Creates a self-signed certificate for
# local development, unless certificate files are already there (e.g. your own from mkcert).
set -eu

dir=/etc/nginx/certs
cert="$dir/dictator.crt"
key="$dir/dictator.key"

if [ -s "$cert" ] && [ -s "$key" ]; then
    echo "$0: using the existing certificate $cert"
    exit 0
fi

echo "$0: no certificate found, creating a self-signed one for localhost"
mkdir -p "$dir"

openssl req -x509 -nodes -sha256 -days 397 \
    -newkey ec -pkeyopt ec_paramgen_curve:prime256v1 \
    -subj "/CN=localhost" \
    -addext "subjectAltName=DNS:localhost,IP:127.0.0.1,IP:::1" \
    -addext "basicConstraints=critical,CA:FALSE" \
    -addext "keyUsage=critical,digitalSignature" \
    -addext "extendedKeyUsage=serverAuth" \
    -keyout "$key" -out "$cert" 2>/dev/null

chmod 600 "$key"
