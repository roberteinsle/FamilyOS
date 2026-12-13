#!/usr/bin/env bash
# Render the social preview (GitHub "Social preview" and the landing page's default
# Open Graph image) from resources/brand/social-preview.svg to
# public/images/social-preview.png (1280×640).
#
# Usage: scripts/build-social-preview.sh
# Needs rsvg-convert (Debian/Ubuntu: apt install librsvg2-bin, macOS: brew install librsvg)
# and the Inter font (Debian/Ubuntu: apt install fonts-inter), otherwise the text falls
# back to another sans-serif font.
#
# After a change, upload the PNG once more under Settings → Social preview on GitHub.
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"
command -v rsvg-convert >/dev/null || { echo "rsvg-convert is missing (package librsvg2-bin)" >&2; exit 1; }
fc-list 2>/dev/null | grep 'Inter' >/dev/null || echo "Warning: font Inter not found, using a fallback font" >&2

mkdir -p "$root/public/images"
rsvg-convert --width 1280 --height 640 --background-color '#fbf4e2' \
    --output "$root/public/images/social-preview.png" "$root/resources/brand/social-preview.svg"

echo "Written public/images/social-preview.png"
