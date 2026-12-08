#! /bin/bash

docker compose -f dc.core.part_000.yml -f dc.env.prod.yml run --rm certbot renew --force-renewal --nginx
