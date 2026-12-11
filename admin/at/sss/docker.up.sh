#! /bin/bash

alina_sudo "${ALINA_ADMIN}/at/local/perms.sh"

docker compose \
    -f dc.core.part_000.yml \
    -f dc.core.part_001.yml \
    -f dc.mcs.videochatrooms.yml \
    -f dc.env.prod.yml \
    up --pull never --no-build -d

alina_sudo "${ALINA_ADMIN}/at/sss/perms.sh"
alina_sudo "${ALINA_ADMIN}/at/sss/socet.restart.sh"
