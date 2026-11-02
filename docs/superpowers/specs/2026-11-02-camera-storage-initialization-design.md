# Camera Storage Initialization Design

## Intent

The camera application must immediately attempt to create the absolute `record.storage` directory configured in `addon/cam/config.php`, while remaining fully usable if creation fails.

## Design

- `Config::load()` normalizes recording settings and then attempts recursive directory creation with mode `0775` (subject to the process umask).
- An existing writable directory produces no warning.
- A creation failure, a non-directory at the configured path, or a non-writable directory is retained as a non-fatal storage warning on `Config`.
- The camera-list API returns that warning alongside the existing catalogue data.
- Application initialization renders the warning through the existing application status panel without preventing the home page or camera operations from loading.
- Recording and snapshot behavior remains unchanged; those operations retain their existing errors if storage is unavailable.

## Approaches

- Selected: initialize during `Config::load()` and expose a non-fatal warning. This satisfies immediate creation without stopping the app.
- Rejected: initialize only on recording/snapshot writes, because creation would not be immediate.
- Rejected: throw during configuration loading, because storage failure must not stop the app.

