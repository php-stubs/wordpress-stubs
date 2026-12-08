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

#for MINOR in                        4.7 4.8 4.9 \
#        5.0 5.1 5.2 5.3 5.4 5.5 5.6 5.7 5.8 5.9 \
#        6.0 6.1 6.2 6.3 6.4 6.5 6.6 6.7 6.8 6.9 \
for MINOR in \
        7.0 7.1 7.2; do
    # Find latest version
    LATEST_FIVE="$(jq -r --arg minor "$MINOR" 'keys[] | select(test("^[0-9]+\\.[0-9]+(\\.[0-9]+)?$")) | select(. == $minor or startswith($minor + "."))' <<<"$CORE_JSON" | sort -V | tail -n 5)"

    if [ -z "${LATEST_FIVE}" ]; then
        echo "No version for ${MINOR}!"
        echo
        continue
    fi

    mapfile -t PATCH_VERSIONS <<<"${LATEST_FIVE}"
    for PATCH in "${PATCH_VERSIONS[@]}"; do
        Do_release "${PATCH}"
    done
done
