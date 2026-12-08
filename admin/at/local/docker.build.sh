#! /bin/bash

docker compose \
    -f dc.all.yml \
    -f dc.all.php82.yml \
    -f dc.all.signal.yml \
    -f dc.all.signal.yml \
    -f dc.mcs.ipcameras.yml \
    -f dc.dev.yml \
    build --no-cache
