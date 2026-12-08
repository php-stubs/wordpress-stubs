#!/usr/bin/env bash

set -euo pipefail

cd "$(dirname "$0")"

Do_release()
{
    local WP_VERSION="$1"
    local VERSION="$WP_VERSION"
    local COMPOSER_JSON
    if [[ "$VERSION" =~ ^[0-9]+\.[0-9]+$ ]]; then
        VERSION="${VERSION}.0"
    fi

    echo "Releasing ${VERSION} version ..."

    if git rev-parse "refs/tags/v${VERSION}" >/dev/null 2>&1; then
        echo "Tag exists!"
        echo
        return 0
    fi

    # Keep Composer metadata and the official archive URL in sync.
    COMPOSER_JSON="$(jq --indent 4 --arg version "$VERSION" --arg wp_version "$WP_VERSION" '
        .require["wordpress/core"] = $version
        | (.repositories[] | select(.type == "package" and .package.name == "wordpress/core") | .package) |= (
            .version = $version
            | .dist.url = ("https://downloads.wordpress.org/release/wordpress-" + $wp_version + ".zip")
        )
    ' source/composer.json)"
    printf '%s\n' "$COMPOSER_JSON" > source/composer.json
    composer run-script post-install-cmd

    # Generate stubs
    echo "Generating stubs ..."
    ./generate.sh

    # Tag version
    git commit --all -m "Generate stubs for WordPress ${VERSION}"
    git tag "v${VERSION}"
}

CORE_JSON="$(wget -q -O- "https://api.wordpress.org/core/stable-check/1.0/")"

MINOR="7.0"

# Find latest version
LATEST_FIVE="$(jq -r --arg minor "$MINOR" 'keys[] | select(test("^[0-9]+\\.[0-9]+(\\.[0-9]+)?$")) | select(. == $minor or startswith($minor + "."))' <<<"$CORE_JSON" | sort -V | tail -n 5)"

if [ -z "${LATEST_FIVE}" ]; then
    echo "No version for ${MINOR}!"
    echo
    exit 0
fi

mapfile -t PATCH_VERSIONS <<<"${LATEST_FIVE}"
for PATCH in "${PATCH_VERSIONS[@]}"; do
    Do_release "${PATCH}"
done
