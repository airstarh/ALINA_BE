#! /bin/bash

alina_sudo "${ALINA_ADMIN}/at/local/perms.sh"

docker compose \
    -f dc.core.part_000.yml \
    -f dc.core.part_001.yml \
    -f dc.mcs.videochatrooms.yml \
    -f dc.mcs.ipcameras.yml \
    -f dc.env.dev.yml \
    up --pull never --no-build -d

alina_sudo "${ALINA_ADMIN}/at/local/perms.sh"
