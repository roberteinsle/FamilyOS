#!/usr/bin/env bash
# Regenerate the PWA icons in public/icons/ and public/favicon.ico from public/favicon.svg.
#
# Usage: scripts/build-icons.sh
# Needs rsvg-convert (Debian/Ubuntu: apt install librsvg2-bin, macOS: brew install librsvg)
# and ImageMagick for the .ico (apt install imagemagick, brew install imagemagick).
#
# After changing the icons, raise ICON_VERSION in App\Support\Brand and VERSION in
# public/sw.js, so browsers and installed apps fetch the new files.
#
# - icon-192, icon-512, apple-touch-icon: the favicon full-bleed (square corners;
#   the platforms round the corners themselves).
# - icon-maskable-512: the glyph shrunk to 80 % on the brand background, so about
#   10 % margin on every side stays inside the maskable safe zone.
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"
src="$root/public/favicon.svg"
out="$root/public/icons"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT

command -v rsvg-convert >/dev/null || { echo "rsvg-convert is missing (package librsvg2-bin)" >&2; exit 1; }
if command -v magick >/dev/null; then im=(magick); elif command -v convert >/dev/null; then im=(convert); else
    echo "ImageMagick is missing (package imagemagick)" >&2; exit 1
fi

# Full-bleed: drop the rounded corners of the background square.
sed 's/ rx="5"//' "$src" > "$tmp/full.svg"

# Maskable: full-bleed background, glyph groups scaled to 80 % around the centre.
sed -e 's/ rx="5"//' \
    -e 's|\(<rect width="24" height="24"[^>]*/>\)|\1<g transform="translate(2.4 2.4) scale(.8)">|' \
    -e 's|</svg>$|</g></svg>|' \
    "$tmp/full.svg" > "$tmp/maskable.svg"

render() { rsvg-convert --width "$2" --height "$2" --output "$out/$3" "$1"; }

render "$tmp/full.svg" 192 icon-192.png
render "$tmp/full.svg" 512 icon-512.png
render "$tmp/full.svg" 180 apple-touch-icon.png
render "$tmp/maskable.svg" 512 icon-maskable-512.png

# favicon.ico for browsers and pages that do not link the SVG (rounded corners kept).
for size in 16 32 48; do
    rsvg-convert --width "$size" --height "$size" --output "$tmp/ico-$size.png" "$src"
done
"${im[@]}" "$tmp/ico-16.png" "$tmp/ico-32.png" "$tmp/ico-48.png" "$root/public/favicon.ico"

echo "Icons written to public/icons/ and public/favicon.ico"
