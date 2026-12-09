#!/usr/bin/env bash
set -euo pipefail

PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$PROJECT_ROOT"

if [ ! -f "$PROJECT_ROOT/vendor/bin/phpunit" ]; then
	if ! command -v composer >/dev/null 2>&1; then
		echo "Error: composer is required to install PHP test dependencies." >&2
		exit 1
	fi
	composer install --no-interaction
fi

# If WP_TESTS_DIR is already provided and populated, run PHPUnit directly.
if [ -n "${WP_TESTS_DIR:-}" ] && [ -f "$WP_TESTS_DIR/includes/functions.php" ]; then
	exec php "$PROJECT_ROOT/vendor/bin/phpunit" "$@"
fi

for cmd in php curl tar; do
	if ! command -v "$cmd" >/dev/null 2>&1; then
		echo "Error: $cmd is required to run tests." >&2
		exit 1
	fi
done

if ! php -r 'exit( extension_loaded( "pdo_sqlite" ) ? 0 : 1 );'; then
	echo "Error: PHP pdo_sqlite extension is required for Docker-free tests." >&2
	exit 1
fi

BASE_TMP="${TMPDIR:-/tmp}"
BASE_TMP="${BASE_TMP%/}"
TEST_ENV_DIR="${WPPV_TEST_ENV_DIR:-$BASE_TMP/wp-post-views-tests}"
WP_CORE_DIR="${WP_CORE_DIR:-$TEST_ENV_DIR/wordpress}"
WP_TESTS_DIR="$TEST_ENV_DIR/wordpress-tests-lib"
WP_VERSION="${WP_VERSION:-latest}"

mkdir -p "$TEST_ENV_DIR"

if [ ! -f "$WP_TESTS_DIR/includes/functions.php" ] || [ ! -f "$WP_CORE_DIR/wp-settings.php" ] || [ ! -f "$WP_TESTS_DIR/wp-tests-config.php" ]; then
	TMPDIR="$TEST_ENV_DIR" \
	WP_CORE_DIR="$WP_CORE_DIR" \
	WP_TESTS_DIR="$WP_TESTS_DIR" \
	WP_INSTALL_TESTS_SKIP_UPDATE_CHECK=true \
	bash "$PROJECT_ROOT/install-wp-tests.sh" wordpress_test root '' localhost "$WP_VERSION" true
fi

SQLITE_DIR="$WP_CORE_DIR/wp-content/plugins/sqlite-database-integration"
if [ ! -f "$WP_CORE_DIR/wp-content/db.php" ] || [ ! -d "$SQLITE_DIR" ]; then
	SQLITE_TAR="$TEST_ENV_DIR/sqlite-database-integration.tar.gz"
	curl -fL --retry 3 -o "$SQLITE_TAR" https://github.com/WordPress/sqlite-database-integration/archive/refs/heads/main.tar.gz
	mkdir -p "$SQLITE_DIR"
	tar --strip-components=1 -zxmf "$SQLITE_TAR" -C "$SQLITE_DIR"
	rm -f "$SQLITE_TAR"
	cp "$SQLITE_DIR/db.copy" "$WP_CORE_DIR/wp-content/db.php"
fi

# Silence PHP 8.5 PDO::sqliteCreateFunction() deprecation in the cached SQLite plugin.
SQLITE_UDF_FILE="$SQLITE_DIR/wp-includes/sqlite/class-wp-sqlite-pdo-user-defined-functions.php"
if [ -f "$SQLITE_UDF_FILE" ] && grep -qE '^[[:space:]]*\$pdo->sqliteCreateFunction\(' "$SQLITE_UDF_FILE"; then
	php -r '
		$file = $argv[1];
		$code = file_get_contents( $file );
		$updated = preg_replace( "/^(\\s*)\\\$pdo->sqliteCreateFunction\\(/m", "$1@\$pdo->sqliteCreateFunction(", $code );
		if ( null !== $updated && $updated !== $code ) {
			file_put_contents( $file, $updated );
		}
	' "$SQLITE_UDF_FILE"
fi

export WP_TESTS_DIR
exec php "$PROJECT_ROOT/vendor/bin/phpunit" "$@"
