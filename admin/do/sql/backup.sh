#!/bin/bash

LOC_DB="${1:?Database name is required}"

echo "Running..."

echo ""
echo ">> $LOC_DB"
LOC_STORAGE="${A_STORAGE}/${SUB_SQL}"
mkdir -p "./${LOC_STORAGE}"

# Increase timeout and buffer settings for large DB
docker exec cnt_alina_mysql sh -c "
    MYSQL_PWD='${MYSQL_ROOT_PASSWORD}' mysql -u root -e \"
        SET GLOBAL max_execution_time = 0;
        SET GLOBAL net_read_timeout = 3600;
        SET GLOBAL net_write_timeout = 3600;
        SET GLOBAL wait_timeout = 28800;
        SET GLOBAL interactive_timeout = 28800;
        SELECT 'Global timeouts increased for backup';
    \"
"

sleep 2

DB_SIZE_BYTES="$(
    docker exec cnt_alina_mysql sh -c \
        "MYSQL_PWD='${MYSQL_ROOT_PASSWORD}' mysql -u root -N -e 'SELECT SUM(data_length+index_length) FROM information_schema.tables WHERE table_schema=\"$LOC_DB\"'"
)"
BACKUP_FILE="./${LOC_STORAGE}/${LOC_DB}.sql.gz"
if command -v pv >/dev/null 2>&1; then
    PROGRESS_COMMAND=(pv -pterb -s "${DB_SIZE_BYTES}")
else
    PROGRESS_COMMAND=(cat)
fi

# Dump in chunks with row-based streaming to avoid memory exhaustion
docker exec cnt_alina_mysql sh -c "
    MYSQL_PWD='${MYSQL_ROOT_PASSWORD}' mysqldump \
        -u root \
        --databases '$LOC_DB' \
        --add-drop-database \
        --add-drop-table \
        --complete-insert \
        --disable-keys \
        --single-transaction \
        --extended-insert=FALSE \
        --set-gtid-purged=OFF \
        --column-statistics=0 \
        --quote-names \
        --max_allowed_packet=1G \
        --net_buffer_length=16384 \
        --quick \
        --skip-opt \
        --skip-lock-tables \
        --skip-add-locks \
        --order-by-primary \
        --hex-blob
" \
    | gzip -c \
    | "${PROGRESS_COMMAND[@]}" \
    > "${BACKUP_FILE}" 2>/dev/null

# Check if dump succeeded
if [ "${PIPESTATUS[0]}" -eq 0 ]; then
    echo "<< $LOC_DB"
else
    echo "❌ Failed to dump $LOC_DB"
    # Restore settings before exit
    docker exec cnt_alina_mysql sh -c "
        MYSQL_PWD='${MYSQL_ROOT_PASSWORD}' mysql -u root -e \"
            SET GLOBAL max_execution_time = $MAX_EXECUTION_TIME_MSECS;
            SET GLOBAL net_read_timeout = 30;
            SET GLOBAL net_write_timeout = 30;
            SET GLOBAL wait_timeout = 28800;
            SET GLOBAL interactive_timeout = 28800;
            SELECT 'Settings restored';
        \" 2>/dev/null
    "
    exit 1
fi

# Restore original settings
docker exec cnt_alina_mysql sh -c "
    MYSQL_PWD='${MYSQL_ROOT_PASSWORD}' mysql -u root -e \"
        SET GLOBAL max_execution_time = $MAX_EXECUTION_TIME_MSECS;
        SET GLOBAL net_read_timeout = 30;
        SET GLOBAL net_write_timeout = 30;
        SET GLOBAL wait_timeout = 28800;
        SET GLOBAL interactive_timeout = 28800;
        SELECT 'Global settings restored to normal';
    \" 2>/dev/null
"

echo ""
echo "Finished"
