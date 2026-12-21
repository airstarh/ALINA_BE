#!/bin/bash

alina_sync_voc() {
    local direction="$1" mode=apply worker db snapshot=""
    shift
    if [[ "${1:-}" == --dry-run ]]; then
        mode=preview
        shift
    fi
    if (( $# )) || [[ "$ALINA_PROFILE" == local && "$direction" != push ]] ||
        [[ "$ALINA_PROFILE" != local && -z "${ALINA_REMOTE_URL:-}" ]]; then
        printf 'Usage: ./alina <profile> do/sql/voc.%s.sh [--dry-run]\n' "$direction" >&2
        return 2
    fi

    # Send the same worker to both PHP containers. No remote deployment or dump files.
    worker=$(sed '1d' "$ALINA_ADMIN/bin/sync.voc.php")
    local -a php=(docker exec -i cnt_alina_php php -r "$worker" --)
    if [[ "$ALINA_PROFILE" != local ]]; then
        local -a remote=(ssh -T -o BatchMode=yes -i "$ALINA_REMOTE_SSH" "$ALINA_REMOTE_URL")
        local remote_php
        # SSH passes its command through the remote login shell. Quote the PHP as one argument.
        remote_php="docker exec -i cnt_alina_php php -r '${worker//\'/\'\\\'\'}' --"
    fi

    for db in "${ALINA_BASES[@]}"; do
        if [[ ! "$db" =~ ^[a-zA-Z0-9_]+$ ]]; then
            printf 'Invalid database name: %s\n' "$db" >&2
            return 2
        fi
        if [[ "$ALINA_PROFILE" == local && "$db" == zero ]]; then
            continue
        fi
        printf '%s: local.zero.voc %s %s.%s.voc\n' "$mode" "$direction" "$ALINA_PROFILE" "$db"
        # Finish reading successfully before allowing any destination writes.
        if [[ "$direction" == pull ]]; then
            snapshot=$("${remote[@]}" "$remote_php $db read" </dev/null) || return
            printf '%s' "$snapshot" | "${php[@]}" zero "$direction" "$mode" || return
        else
            if [[ -z "$snapshot" ]]; then
                snapshot=$("${php[@]}" zero read </dev/null) || return
            fi
            if [[ "$ALINA_PROFILE" == local ]]; then
                printf '%s' "$snapshot" | "${php[@]}" "$db" "$direction" "$mode" || return
            else
                printf '%s' "$snapshot" | "${remote[@]}" "$remote_php $db $direction $mode" || return
            fi
        fi
    done
}
