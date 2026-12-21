#!/bin/sh
# Checks a running copy of the site from outside.
# Usage: scripts/smoke.sh <url> [noindex|indexable]
set -u

base="${1:?Usage: scripts/smoke.sh <url> [noindex|indexable]}"
base="${base%/}"
mode="${2:-noindex}"
failed=0

fail() {
    echo "FAIL $1"
    failed=1
}

check() {
    path="$1"
    want="$2"
    headers=$(curl -sS -o /dev/null -D - --max-time 90 "$base$path" | tr -d '\r')
    status=$(printf '%s\n' "$headers" | awk 'toupper($1) ~ /^HTTP/ { code = $2 } END { print code }')

    [ "$status" = "$want" ] || fail "$path answered '$status', expected $want"

    if printf '%s\n' "$headers" | grep -qi '^set-cookie:'; then
        fail "$path sets a cookie"
    fi

    if printf '%s\n' "$headers" | grep -qi '^x-robots-tag:.*noindex'; then
        [ "$mode" = noindex ] || fail "$path still says noindex"
    else
        [ "$mode" = indexable ] || fail "$path is missing noindex"
    fi
}

check / 200
check /up 200
check /no-such-page/ 404

# Search engine files, and the security headers on the home page.
robots=$(curl -sS --max-time 90 "$base/robots.txt")
if [ "$mode" = noindex ]; then
    printf '%s\n' "$robots" | grep -qx 'Disallow: /' || fail "/robots.txt does not keep crawlers out"
else
    printf '%s\n' "$robots" | grep -q '^Sitemap: ' || fail "/robots.txt has no sitemap line"
    printf '%s\n' "$robots" | grep -qx 'Disallow: /' && fail "/robots.txt still blocks everything"
fi

curl -sS --max-time 90 "$base/sitemap.xml" | grep -q '<urlset' || fail "/sitemap.xml is not a sitemap"

home_headers=$(curl -sS -o /dev/null -D - --max-time 90 "$base/" | tr -d '\r')
for name in content-security-policy x-content-type-options referrer-policy permissions-policy; do
    printf '%s\n' "$home_headers" | grep -qi "^$name:" || fail "/ is missing the $name header"
done

# The staff sign-in opens, and the files it needs were published.
for path in /admin/login /css/filament/filament/app.css /js/filament/filament/app.js; do
    status=$(curl -sS -o /dev/null -w '%{http_code}' --max-time 90 "$base$path")
    [ "$status" = 200 ] || fail "$path answered '$status', expected 200"
done

[ "$failed" -eq 0 ] && echo "All checks passed for $base"
exit "$failed"
