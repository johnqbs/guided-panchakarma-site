#!/usr/bin/env bash
# Generates the responsive image sizes, the social share image, the Event
# crops and the icons. Run it once whenever a photo is replaced:
#
#   bash scripts/make-images.sh
#
# Needs ImageMagick 6.9+ or 7 with WebP support (`convert -list format | grep WEBP`)
#
# Source photos live in images/<name>.jpg (the full-size original). Each one
# gets <name>-640/-960/-1280/-1600 in JPG and WebP. A photo is never enlarged:
# if the original is narrower than a size, that size is saved at the
# original's width, so the file names the HTML uses always exist.
set -euo pipefail
cd "$(dirname "$0")/.."

if command -v magick >/dev/null 2>&1; then IM=(magick); else IM=(convert); fi
WIDTHS=(640 960 1280 1600)
FONT="scripts/assets/CormorantGaramond-Medium.ttf"

BASES=(
  kerala-misty-hills-sunrise kerala-backwaters-morning ayurvedic-oil-and-herbs
  ayurvedic-spices-cooking ayurvedic-herb-leaves rasayana-villa-kerala
  rasayana-ayurveda-centre-villas morning-herbal-tea-ritual rasayana-garden-pathway
  ayurvedic-treatment-room-lamp western-ghats-kerala-landscape lotus-pond-kerala
  kerala-palms-sunset marisa-toriggino eva-madhavan
)

for base in "${BASES[@]}"; do
  src="images/$base.jpg"
  [ -f "$src" ] || { echo "missing $src" >&2; exit 1; }
  for w in "${WIDTHS[@]}"; do
    # "${w}x>" shrinks only, never enlarges.
    "${IM[@]}" "$src" -auto-orient -strip -resize "${w}x>" -sampling-factor 4:2:0 \
      -interlace JPEG -quality 80 "images/$base-$w.jpg"
    "${IM[@]}" "$src" -auto-orient -strip -resize "${w}x>" -quality 78 \
      -define webp:method=6 "images/$base-$w.webp"
  done
  echo "sized $base"
done

# Share image, 1200x630, title set over the hero photo.
hero="images/kerala-misty-hills-sunrise.jpg"
"${IM[@]}" "$hero" -auto-orient -resize 1200x630^ -gravity center -extent 1200x630 \
  \( -size 1200x630 gradient:'rgba(43,38,32,0.15)-rgba(43,38,32,0.72)' \) -composite \
  -font "$FONT" -fill '#F6F1E7' -gravity south \
  -pointsize 74 -annotate +0+150 'The Guided Panchakarma Experience' \
  -pointsize 34 -annotate +0+92 'Kerala, India  ·  March 3–17, 2027' \
  -strip -quality 82 images/og-image.jpg
echo "made og-image.jpg"

# Event structured-data crops from the hero (1:1, 4:3, 16:9).
crop() { # $1 ratio-w $2 ratio-h $3 out
  local W H cw ch
  read -r W H < <("${IM[@]}" "$hero" -auto-orient -format '%w %h\n' info:)
  cw=$W; ch=$(( W * $2 / $1 ))
  if [ "$ch" -gt "$H" ]; then ch=$H; cw=$(( H * $1 / $2 )); fi
  "${IM[@]}" "$hero" -auto-orient -strip -gravity center -crop "${cw}x${ch}+0+0" +repage \
    -resize '1200x1200>' -quality 80 "$3"
}
crop 1 1 images/event-1x1.jpg
crop 4 3 images/event-4x3.jpg
crop 16 9 images/event-16x9.jpg
echo "made Event crops"

# Icons: the same leaf as favicon.svg, drawn with ImageMagick so no SVG
# renderer is needed (64-unit artwork drawn at 8x, then scaled down).
"${IM[@]}" -size 512x512 xc:none -fill '#F6F1E7' -draw 'roundrectangle 0,0 511,511 112,112' \
  -fill '#556030' -draw "path 'M128 384C112 240 208 112 400 96c16 176-96 304-272 288z'" \
  -fill none -stroke '#F6F1E7' -strokewidth 19 -draw "path 'M144 368C208 288 272 224 352 160'" \
  images/icon-512-master.png
"${IM[@]}" images/icon-512-master.png -resize 32x32 favicon-32.png
"${IM[@]}" images/icon-512-master.png -background '#F6F1E7' -flatten -resize 180x180 apple-touch-icon.png
"${IM[@]}" images/icon-512-master.png -resize 192x192 icon-192.png
mv images/icon-512-master.png icon-512.png
echo "made icons"
