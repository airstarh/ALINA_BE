#! /bin/bash

docker compose -f dc.core.part_000.yml -f dc.prod.yml run --rm certbot renew --force-renewal --nginx
