#!/bin/bash

alina_sync_voc() {
    local direction="$1" mode=apply worker db snapshot
    shift
    if [[ "${1:-}" == --dry-run ]]; then
        mode=preview
        shift
    fi
    if (( $# )) || [[ -z "${ALINA_REMOTE_URL:-}" || "${ALINA_PROFILE}" == local ]]; then
        printf 'Usage: ./alina <remote-profile> do/sql/sync.voc.%s.sh [--dry-run]\n' "$direction" >&2
        return 2
    fi

    # Send the same worker to both PHP containers. No remote deployment or dump files.
    worker=$(sed '1d' "$ALINA_ADMIN/bin/sync.voc.php")
    local -a php=(docker exec -i cnt_alina_php php -r "$worker" --)
    local -a remote=(ssh -T -o BatchMode=yes -i "$ALINA_REMOTE_SSH" "$ALINA_REMOTE_URL")
    local remote_php
    # SSH passes its command through the remote login shell. Quote the PHP as one argument.
    remote_php="docker exec -i cnt_alina_php php -r '${worker//\'/\'\\\'\'}' --"

    for db in "${ALINA_BASES[@]}"; do
        if [[ ! "$db" =~ ^[a-zA-Z0-9_]+$ ]]; then
            printf 'Invalid database name: %s\n' "$db" >&2
            return 2
        fi
        printf '%s: local.zero.voc %s %s.%s.voc\n' "$mode" "$direction" "$ALINA_PROFILE" "$db"
        # Finish reading successfully before allowing any destination writes.
        if [[ "$direction" == from_remote ]]; then
            snapshot=$("${remote[@]}" "$remote_php $db read" </dev/null) || return
            printf '%s' "$snapshot" | "${php[@]}" zero "$direction" "$mode" || return
        else
            snapshot=$("${php[@]}" zero read </dev/null) || return
            printf '%s' "$snapshot" | "${remote[@]}" "$remote_php $db $direction $mode" || return
        fi
    done
}
