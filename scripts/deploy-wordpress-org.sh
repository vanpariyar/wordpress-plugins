#!/usr/bin/env bash
# Deploy a monorepo plugin to WordPress.org SVN (trunk + tags/<version>).
#
# Usage:
#   WORDPRESS_USERNAME=... WORDPRESS_PASSWORD=... \
#     scripts/deploy-wordpress-org.sh <plugin-slug> <version> [--dry-run]
#
# Version may be passed with or without a leading "v" (e.g. 1.0.0 or v1.0.0).

set -euo pipefail

MONOREPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PLUGINS_DIR="$MONOREPO_ROOT/plugins"

usage() {
	cat <<'EOF'
Usage:
  scripts/deploy-wordpress-org.sh <plugin-slug> <version> [--dry-run]
  scripts/deploy-wordpress-org.sh <plugin-slug> --assets-only [--dry-run]

Environment:
  WORDPRESS_USERNAME   WordPress.org SVN username (required unless --dry-run)
  WORDPRESS_PASSWORD   WordPress.org application password (required unless --dry-run)
EOF
}

resolve_assets_dir() {
	local plugin_dir="$1"

	if [ -d "$plugin_dir/.wporg_assets" ]; then
		echo "$plugin_dir/.wporg_assets"
	elif [ -d "$plugin_dir/.wordpress-org" ]; then
		echo "$plugin_dir/.wordpress-org"
	else
		return 1
	fi
}

sync_wporg_assets() {
	local plugin_dir="$1"
	local svn_assets_dir="$2"
	local assets_src=""

	if ! assets_src="$(resolve_assets_dir "$plugin_dir")"; then
		return 0
	fi

	echo "Syncing WordPress.org assets from $assets_src..."
	mkdir -p "$svn_assets_dir"
	rsync -a --delete \
		--exclude 'README.md' \
		--include '*/' \
		--include '*.png' --include '*.jpg' --include '*.jpeg' --include '*.gif' --include '*.svg' --include '*.json' \
		--exclude '*' \
		"$assets_src/" "$svn_assets_dir/"
}

set_asset_mime_types() {
	local svn_dir="$1"

	(
		cd "$svn_dir"
		for png in assets/*.png; do
			[ -f "$png" ] || continue
			svn propset svn:mime-type image/png "$png" >/dev/null 2>&1 || true
		done
		for jpg in assets/*.jpg assets/*.jpeg; do
			[ -f "$jpg" ] || continue
			svn propset svn:mime-type image/jpeg "$jpg" >/dev/null 2>&1 || true
		done
		for gif in assets/*.gif; do
			[ -f "$gif" ] || continue
			svn propset svn:mime-type image/gif "$gif" >/dev/null 2>&1 || true
		done
		for svg in assets/*.svg; do
			[ -f "$svg" ] || continue
			svn propset svn:mime-type image/svg+xml "$svg" >/dev/null 2>&1 || true
		done
		for json in assets/blueprints/*.json; do
			[ -f "$json" ] || continue
			svn propset svn:mime-type text/plain "$json" >/dev/null 2>&1 || true
		done
	)
}

if [ $# -lt 2 ]; then
	usage
	exit 1
fi

SLUG="$1"
ASSETS_ONLY=false
VERSION=""
DRY_RUN=false

if [ "$2" = "--assets-only" ]; then
	ASSETS_ONLY=true
else
	VERSION="${2#v}"
fi

if [ "${3:-}" = "--dry-run" ]; then
	DRY_RUN=true
fi

PLUGIN_DIR="$PLUGINS_DIR/$SLUG"
CONFIG_FILE="$MONOREPO_ROOT/.github/wporg-plugins.json"

if [ ! -d "$PLUGIN_DIR" ]; then
	echo "Plugin not found: $SLUG" >&2
	exit 1
fi

if [ ! -f "$CONFIG_FILE" ] || ! jq -e --arg slug "$SLUG" 'has($slug)' "$CONFIG_FILE" >/dev/null 2>&1; then
	echo "Plugin '$SLUG' is not listed in .github/wporg-plugins.json. Skipping WordPress.org deploy." >&2
	exit 1
fi

if [ "$DRY_RUN" = false ]; then
	if [ -z "${WORDPRESS_USERNAME:-}" ] || [ -z "${WORDPRESS_PASSWORD:-}" ]; then
		echo "WORDPRESS_USERNAME and WORDPRESS_PASSWORD are required." >&2
		exit 1
	fi
fi

SVN_SLUG="$(jq -r --arg slug "$SLUG" '.[$slug].slug // $slug' "$CONFIG_FILE")"
SVN_URL="${WPORG_SVN_URL:-https://plugins.svn.wordpress.org/${SVN_SLUG}/}"
SVN_URL="${SVN_URL%/}/"

STAGING_ROOT="$(mktemp -d)"
SVN_DIR=""
cleanup() {
	rm -rf "$STAGING_ROOT"
	if [ -n "$SVN_DIR" ]; then
		rm -rf "$SVN_DIR"
	fi
}
trap cleanup EXIT

if [ "$ASSETS_ONLY" = true ]; then
	ASSETS_SRC="$(resolve_assets_dir "$PLUGIN_DIR" || true)"
	if [ -z "$ASSETS_SRC" ]; then
		echo "No .wporg_assets/ or .wordpress-org/ directory found in $PLUGIN_DIR" >&2
		exit 1
	fi

	echo "Preparing WordPress.org assets deploy for $SVN_SLUG from $ASSETS_SRC"

	if [ "$DRY_RUN" = true ]; then
		echo "Dry run: would sync WordPress.org assets to ${SVN_URL}assets/"
		find "$ASSETS_SRC" -type f \( -iname '*.png' -o -iname '*.jpg' -o -iname '*.jpeg' -o -iname '*.gif' -o -iname '*.svg' -o -iname '*.json' \) | sort
		exit 0
	fi

	if ! command -v svn >/dev/null 2>&1; then
		echo "Subversion (svn) is required but not installed." >&2
		exit 1
	fi

	SVN_AUTH_ARGS=(
		--username "$WORDPRESS_USERNAME"
		--password "$WORDPRESS_PASSWORD"
		--no-auth-cache
		--non-interactive
	)

	SVN_DIR="$(mktemp -d)"
	echo "Checking out WordPress.org SVN repository..."
	svn checkout --depth immediates "$SVN_URL" "$SVN_DIR" "${SVN_AUTH_ARGS[@]}"
	(
		cd "$SVN_DIR"
		if svn info assets >/dev/null 2>&1; then
			svn update --set-depth infinity assets "${SVN_AUTH_ARGS[@]}"
		fi

		sync_wporg_assets "$PLUGIN_DIR" "$SVN_DIR/assets"
		set_asset_mime_types "$SVN_DIR"

		svn add --force assets >/dev/null
		while IFS= read -r missing_path; do
			[ -n "$missing_path" ] || continue
			svn rm --force "$missing_path" >/dev/null
		done < <(svn status assets | awk '/^!/ {sub(/^![[:space:]]*/, ""); print}')

		if [ -n "$(svn status assets)" ]; then
			echo "Committing assets..."
			svn commit assets \
				-m "Update ${SVN_SLUG} WordPress.org assets from GitHub (${GITHUB_REPOSITORY:-local}@${GITHUB_SHA:-manual})" \
				"${SVN_AUTH_ARGS[@]}"
		else
			echo "No asset changes to commit."
		fi
	)

	echo "Deployed ${SVN_SLUG} assets to WordPress.org SVN."
	exit 0
fi

MAIN_FILE="$(find "$PLUGIN_DIR" -maxdepth 1 -name "*.php" -exec grep -l "Plugin Name:" {} \; | head -n 1)"
if [ -z "$MAIN_FILE" ]; then
	echo "No plugin header found in $PLUGIN_DIR" >&2
	exit 1
fi

HEADER_VERSION="$(grep -i "Version:" "$MAIN_FILE" | sed -E 's/.*Version:[[:space:]]*([0-9.]+).*/\1/' | tr -d '\r' | head -n 1)"
if [ "$HEADER_VERSION" != "$VERSION" ]; then
	echo "Version mismatch: tag/release is $VERSION but plugin header is $HEADER_VERSION" >&2
	exit 1
fi

STAGING_DIR="$(bash "$MONOREPO_ROOT/scripts/stage-plugin.sh" "$SLUG" "$STAGING_ROOT")"
SVN_DIR="$(mktemp -d)"

echo "Preparing WordPress.org deploy for $SVN_SLUG version $VERSION"

if [ "$DRY_RUN" = true ]; then
	echo "Dry run: would rsync staged plugin to SVN trunk and create tags/$VERSION"
	echo "Staged files:"
	find "$STAGING_DIR" -type f | wc -l | awk '{print "  " $1 " files"}'
	du -sh "$STAGING_DIR" | awk '{print "  " $1 " total"}'
	if [ -f "$PLUGIN_DIR/package.json" ]; then
		BLOCK_COUNT="$(find "$STAGING_DIR/build" -name 'block.json' 2>/dev/null | wc -l | tr -d ' ')"
		if [ "$BLOCK_COUNT" -gt 0 ]; then
			echo "  compiled block.json files: $BLOCK_COUNT"
		else
			echo "  compiled block.json files: missing" >&2
			exit 1
		fi
	fi
	exit 0
fi

if ! command -v svn >/dev/null 2>&1; then
	echo "Subversion (svn) is required but not installed." >&2
	exit 1
fi

SVN_AUTH_ARGS=(
	--username "$WORDPRESS_USERNAME"
	--password "$WORDPRESS_PASSWORD"
	--no-auth-cache
	--non-interactive
)

if svn info "${SVN_URL}tags/${VERSION}" "${SVN_AUTH_ARGS[@]}" >/dev/null 2>&1; then
	echo "SVN tag tags/$VERSION already exists." >&2
	exit 1
fi

echo "Checking out WordPress.org SVN repository..."
svn checkout --depth immediates "$SVN_URL" "$SVN_DIR" "${SVN_AUTH_ARGS[@]}"
(
	cd "$SVN_DIR"
	svn update --set-depth infinity trunk "${SVN_AUTH_ARGS[@]}"
	if svn info assets >/dev/null 2>&1; then
		svn update --set-depth infinity assets "${SVN_AUTH_ARGS[@]}"
	fi

	echo "Syncing plugin files to trunk..."
	rsync -ra --delete "$STAGING_DIR/" trunk/

	sync_wporg_assets "$PLUGIN_DIR" "$SVN_DIR/assets"
	set_asset_mime_types "$SVN_DIR"

	SVN_TARGETS=(trunk)
	if [ -d assets ]; then
		SVN_TARGETS+=(assets)
	fi

	svn add --force "${SVN_TARGETS[@]}" >/dev/null
	while IFS= read -r missing_path; do
		[ -n "$missing_path" ] || continue
		svn rm --force "$missing_path" >/dev/null
	done < <(svn status "${SVN_TARGETS[@]}" | awk '/^!/ {sub(/^![[:space:]]*/, ""); print}')

	if [ -n "$(svn status "${SVN_TARGETS[@]}")" ]; then
		echo "Committing trunk and assets..."
		svn commit "${SVN_TARGETS[@]}" \
			-m "Release ${SVN_SLUG} ${VERSION} from GitHub (${GITHUB_REPOSITORY:-local}@${GITHUB_SHA:-manual})" \
			"${SVN_AUTH_ARGS[@]}"
	else
		echo "No trunk or asset changes to commit."
	fi

	echo "Creating tag tags/$VERSION..."
	svn copy --parents \
		"${SVN_URL}trunk" \
		"${SVN_URL}tags/${VERSION}" \
		-m "Tag ${SVN_SLUG} ${VERSION} from GitHub (${GITHUB_REPOSITORY:-local}@${GITHUB_SHA:-manual})" \
		"${SVN_AUTH_ARGS[@]}"
)

echo "Deployed ${SVN_SLUG} ${VERSION} to WordPress.org SVN."
