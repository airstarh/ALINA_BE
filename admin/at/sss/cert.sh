#!/bin/bash

docker compose \
  -f dc.core.part_000.yml \
  -f dc.env.prod.yml \
  run --rm \
  srv_alina_certbot \
  certonly \
  --webroot \
  --webroot-path=/var/www/certbot \
  --email vsevolod.azovsky@gmail.com \
  --agree-tos \
  --no-eff-email \
  -d ospl1942.ru \
  --cert-name ospl1942.ru \
  --force-renewal
