#!/usr/bin/env bash
# Render the two preview images:
# - resources/brand/social-preview.svg → public/images/social-preview.png (1280×640):
#   GitHub "Social preview" and README, with English text
# - resources/brand/link-preview.svg → public/images/link-preview.png (1200×630):
#   default Open Graph image of the landing page, without text (works in every language)
#
# Usage: scripts/build-social-preview.sh
# Needs rsvg-convert (Debian/Ubuntu: apt install librsvg2-bin, macOS: brew install librsvg)
# and the Inter font (Debian/Ubuntu: apt install fonts-inter), otherwise the text falls
# back to another sans-serif font.
#
# After a change, upload social-preview.png once more under Settings → Social preview on
# GitHub. Messengers cache link-preview.png by its URL: give it a new file name when it changes.
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"
command -v rsvg-convert >/dev/null || { echo "rsvg-convert is missing (package librsvg2-bin)" >&2; exit 1; }
fc-list 2>/dev/null | grep 'Inter' >/dev/null || echo "Warning: font Inter not found, using a fallback font" >&2

mkdir -p "$root/public/images"
rsvg-convert --width 1280 --height 640 --background-color '#fbf4e2' \
    --output "$root/public/images/social-preview.png" "$root/resources/brand/social-preview.svg"
rsvg-convert --width 1200 --height 630 --background-color '#fbf4e2' \
    --output "$root/public/images/link-preview.png" "$root/resources/brand/link-preview.svg"

echo "Written public/images/social-preview.png and public/images/link-preview.png"
