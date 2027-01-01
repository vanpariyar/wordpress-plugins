---
name: wordpress-plugin-development
description: >-
  Develop, test, verify, version-bump, and deploy WordPress plugins in this
  monorepo. Use whenever creating or updating any plugin under plugins/,
  building block assets, running PHPCS/PHPUnit checks, or preparing a release
  for WordPress.org so plugin versions are always updated before deployment.
---

# WordPress Plugin Development & Release Workflow

Use this skill when developing, updating, verifying, or preparing a WordPress plugin under `plugins/<slug>/` for release to GitHub and WordPress.org.

## Monorepo Conventions

- Canonical plugin directories live under `plugins/<slug>/` (for example `sahajanand-post-to-speech`, `social-gallery-block`, `wp-post-views`).
- WordPress.org auto-deploy plugins are registered in `.github/wporg-plugins.json`.
- Automated releases run in `.github/workflows/release-plugins.yml` on pushes to `main` / `master`:
  - Detects the `Version:` header in each plugin's main PHP file.
  - Only releases and deploys to WordPress.org SVN when no `<slug>/v<version>` git tag exists yet.
  - Calls `scripts/deploy-wordpress-org.sh`, which fails if `tags/<version>` already exists in WordPress.org SVN or if the plugin header version does not match.

## 1. Plugin Development Standards

### PHP & WordPress Security
- Follow WordPress Coding Standards (`phpcs.xml.dist`) and PHP `7.4+` compatibility.
- Prefix all global functions, classes, constants, hooks, options, and REST namespaces with one of the plugin's prefixes configured in `phpcs.xml.dist`.
- Never trust raw input: sanitize on input (`sanitize_text_field`, `absint`, etc.), verify nonces and capabilities (`current_user_can`, `check_ajax_referer`, REST `permission_callback`), and escape on output (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`).
- Run quality checks from the repository root:
  ```bash
  composer lint
  composer lint:fix
  composer analyze
  composer test
  ```

### Block & Frontend Assets
- For block plugins (containing `package.json`), develop inside `plugins/<slug>/src/` and compile to `build/`:
  ```bash
  cd plugins/<slug>
  npm install --legacy-peer-deps
  npm run build
  ```
- Ensure `plugins/<slug>/.distignore` excludes development files (`src/`, `tests/`, `node_modules/`, `.wporg_assets/`, `package.json`, `package-lock.json`) while keeping `build/` in the distributed zip.

## 2. Mandatory Version Bump After Updates (Before WordPress.org Deployment)

**Rule:** After ANY update to a plugin under `plugins/<slug>/`—including PHP/JS code changes, block updates, bug fixes, or `readme.txt` updates such as `Tested up to`—you **must bump the plugin version before committing/pushing for deployment to WordPress.org** so WordPress.org and users receive the latest version.

### Step-by-Step Version Update

1. Check current versions across plugins:
   ```bash
   ./scripts/bump-plugin-version.sh --list
   ```
2. Bump the version (`patch`, `minor`, `major`, or an explicit `X.Y.Z` semver):
   ```bash
   ./scripts/bump-plugin-version.sh <slug> patch
   ```
   This updates:
   - Main plugin PHP header (`* Version: X.Y.Z`)
   - `readme.txt` (`Stable tag: X.Y.Z`)
   - `package.json` (`"version": "X.Y.Z"`) when present
   - `block.json` files outside `build/` and `node_modules/` when present
3. Update any additional version references not handled by `bump-plugin-version.sh`:
   - PHP version constants in the main plugin file (e.g., `define( 'SAHAJANAND_POST_TO_SPEECH_VERSION', 'X.Y.Z' );`).
   - Hardcoded version strings in `wp_register_style()` / `wp_register_script()` calls (e.g., in `plugins/social-gallery-block/plugin.php`).
   - Add a `== Changelog ==` entry (`= X.Y.Z =`) in `plugins/<slug>/readme.txt` summarizing the update.
4. Rebuild block assets (if `plugins/<slug>/package.json` exists) so compiled `build/block.json` reflects the updated version:
   ```bash
   ( cd plugins/<slug> && npm run build )
   ```

## 3. Pre-Deployment Verification

Before pushing to `main` / `master` or running a WordPress.org deployment, verify:

1. **All version fields match** the new version:
   ```bash
   grep -rnE "Version:|Stable tag:|\"version\"|_VERSION" "plugins/<slug>" \
     --exclude-dir=node_modules --exclude-dir=build --exclude-dir=vendor --exclude=package-lock.json
   ```
   Confirm the version is newer than existing git tags (`git tag -l "<slug>/v*"`).
2. **Lint & tests pass**:
   ```bash
   composer lint
   composer test
   ```
3. **Distribution zip & Plugin Check pass**:
   ```bash
   ./scripts/pack-plugin.sh <slug> /tmp
   ./scripts/verify-plugin.sh <slug>
   ```
   Confirm `build/block.json` and `build/index.js` are present (for block plugins) and dev paths (`node_modules/`, `.wporg_assets/`) are excluded.
4. **WordPress.org SVN dry-run passes** (for plugins in `.github/wporg-plugins.json`):
   ```bash
   bash scripts/deploy-wordpress-org.sh <slug> <new-version> --dry-run
   ```
5. Commit and push to `main` / `master` to trigger `.github/workflows/release-plugins.yml`, or deploy manually via `Actions -> Deploy to WordPress.org` / `scripts/deploy-wordpress-org.sh <slug> <new-version>`.
