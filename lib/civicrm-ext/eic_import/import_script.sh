#!/usr/bin/env bash
#
# CiviCRM CSV import driver for the eic_import tool.
#
# Picks the newest CSV matching each (table, program[, suffix]) combination
# and feeds it to `cv php:script import.php`, logging each run.
#
# Layout (inside the container):
#   import tool : /opt/drupal/civicrm-ext/eic_import
#   csv dir     : /opt/drupal/tmp/data/csv
#   log dir     : /opt/drupal/tmp/data/log
#
# CSV naming convention:
#   <table>[<suffix>]_<program>_<date>.csv   e.g. organisation_5_2026-10-27_18_23.csv
#                                                  consortium-soe_5_2026-10-27_22_30.csv
#
# The import tool uses PLURAL command names (organisations, persons, ...),
# so the singular table name gets an "s" appended.

set -euo pipefail

# --- Configuration ----------------------------------------------------------

IMPORT_DIR="${IMPORT_DIR:-/opt/drupal/civicrm-ext/eic_import}"
POD_DATA_SET="${DATA_SET:-PROD_pod_data_20261029}"
CSV_DIR="${CSV_DIR:-/opt/drupal/private_files/pod_imports/${POD_DATA_SET}}"
LOG_DIR="${LOG_DIR:-/opt/drupal/private_files/pod_imports/${POD_DATA_SET}_log}"
CV_USER="${CV_USER:-admin}"

mkdir -p "$LOG_DIR"

# Programs come from the command line (e.g. ./import_script.sh 14 19).
# With no arguments, fall back to the default list below.
if [[ $# -gt 0 ]]; then
    PROGRAMS=("$@")
else
    PROGRAMS=(1 5 6 7 13 14 19)
fi
TABLES=(person organisation project contact consortium)

# --- Import one (table, program, [suffix]) ----------------------------------
#
#   import <table> <program> [suffix]
#
# suffix is optional (e.g. "-soe") and is appended to the table name when
# matching the CSV file, matching files like: <table><suffix>_<program>_*.csv
import() {
    local table="$1"
    local program="$2"
    local suffix="${3:-}"

    local pattern="${CSV_DIR}/${table}${suffix}_${program}_"*.csv
    local csv
    # Newest matching file by mtime; guard against no-match (nullglob off here).
    csv=$(ls -1 --sort=time ${pattern} 2>/dev/null | head -n 1 || true)

    if [[ -z "$csv" ]]; then
        echo "WARN: no CSV found for ${table}${suffix} program ${program} (pattern: ${pattern})" >&2
        return 0
    fi

    local log="${LOG_DIR}/$(date +%Y%m%d%H%M)-$(basename "$csv").log"

    echo "Importing ${csv}"
    echo "  -> log: ${log}"

    # Capture cv's real exit code even though stdout/stderr go through tee.
    local rc
    cv --verbose --user="$CV_USER" php:script import.php -- \
        "${table}s" --file="$csv" --update-existing 2>&1 | tee "$log"
    rc="${PIPESTATUS[0]}"

    if [[ "$rc" -ne 0 ]]; then
        echo "WARN: import of ${csv} exited with code ${rc} (see ${log})" >&2
    fi
    return "$rc"
}

# --- Main --------------------------------------------------------------------

main() {
    cd "$IMPORT_DIR"

    date

    local failures=0

    # Standard imports: every table for every program.
    for program in "${PROGRAMS[@]}"; do
        for table in "${TABLES[@]}"; do
            import "$table" "$program" || failures=$((failures + 1))
        done
    done

    # State-of-engagement (-soe) imports: same program list. import() warns
    # and skips when a program has no matching -soe CSV.
    for program in "${PROGRAMS[@]}"; do
        for table in "${TABLES[@]}"; do
            import "$table" "$program" "-soe" || failures=$((failures + 1))
        done
    done

    date

    if [[ "$failures" -gt 0 ]]; then
        echo "Completed with ${failures} import(s) reporting failures. Check the logs in ${LOG_DIR}." >&2
        exit 1
    fi

    echo "All imports completed successfully."
}

main "$@"
