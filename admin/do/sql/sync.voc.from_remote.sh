#!/bin/bash
# shellcheck source=../../bin/function/alina_sync_voc.sh
source "$ALINA_ADMIN/bin/function/alina_sync_voc.sh"
alina_sync_voc from_remote "$@"
