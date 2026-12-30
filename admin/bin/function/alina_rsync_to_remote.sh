#!/bin/bash

alina_rsync_to_remote() {
    local SOURCE="$1"
    local TARGET="$2"
    local log_file

    log_file="$(mktemp /tmp/alina_rsync_errors.XXXXXX.log)" || return

    echo ""
    echo ""
    echo ""
    echo ""
    echo ""
    echo ""
    echo ""
    echo ""
    echo ""
    echo ""
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
    echo "RSYNC..."
    echo "📌 FROM---$SOURCE"
    echo "📌 TO-----${ALINA_REMOTE_URL}:${TARGET}"
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"

    ssh "${ALINA_REMOTE_URL%%:*}" "mkdir -p \"${TARGET}\""

    rsync \
        -rltLvz \
        --itemize-changes \
        --skip-compress=jpg,jpeg,png,gif,mp4,mp3,zip,gz,pdf \
        --delete-after \
        --no-perms \
        --numeric-ids \
        --owner \
        --group \
        --omit-dir-times \
        --checksum \
        --filter='- **/cfg/db.php' \
        --filter='- **/cfg/mailer.php' \
        --filter='- **/*code-workspace' \
        --filter='- /database/' \
        --filter='P /database/' \
        --filter='- **/log/' \
        --filter='P **/log/' \
        --filter='- **/uploads/' \
        --filter='P **/uploads/' \
        --filter='- **/.git/' \
        --filter='P **/.git/' \
        --filter='- **/.idea/' \
        --filter='P **/.idea/' \
        --filter='- **/.vscode/' \
        --filter='P **/.vscode/' \
        --filter='- **/nbproject/' \
        --filter='P **/nbproject/' \
        --filter='- **/letsencrypt/' \
        --filter='P **/letsencrypt/' \
        -e "ssh" \
        --log-file="$log_file" \
        --rsync-path="sudo rsync" \
        --force \
        --whole-file \
        "${SOURCE}/" \
        "${ALINA_REMOTE_URL}:${TARGET}/" > /dev/null

    local rsync_status=$?

    if [[ $rsync_status -ne 0 ]] && [[ $rsync_status -ne 24 ]]; then
        echo "ERROR: rsync failed (exit: $rsync_status)"
        grep -E "failed|skipped|error" "$log_file"
        rm -f -- "$log_file"
        return $rsync_status
    fi

    if grep -E "failed|skipped|error" "$log_file"; then
        :
    else
        echo "No transfer problems"
    fi

    rm -f -- "$log_file"

    return $rsync_status
}

export alina_rsync_to_remote
