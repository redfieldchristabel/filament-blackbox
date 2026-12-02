#!/usr/bin/env bash
# Turns tools/demo/shots/* (from shoot.mjs) into the README images and the cover.
# Needs imagemagick, ffmpeg and pngquant.
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
S="$HERE/shots"; I="$HERE/../../images"
mkdir -p "$I"
for n in page slideover diff revert dark; do
  convert "$S/$n.png" -resize '1440x>' -strip "$I/blackbox-$n.png"
  command -v pngquant >/dev/null && pngquant --force --skip-if-larger --quality 70-90 --output "$I/blackbox-$n.png" "$I/blackbox-$n.png" || true
done
convert "$S/cover.png" -resize 1280x720! -strip "$I/cover.png"
command -v pngquant >/dev/null && pngquant --force --skip-if-larger --quality 75-92 --output "$I/cover.png" "$I/cover.png" || true
# Animated preview: 960 px wide, 10 fps, palette per clip.
ffmpeg -v error -y -i "$S/clip.webm" -vf "fps=10,scale=960:-1:flags=lanczos,split[a][b];[a]palettegen=max_colors=128:stats_mode=diff[p];[b][p]paletteuse=dither=bayer:bayer_scale=4:diff_mode=rectangle" "$I/blackbox-preview.gif"
ls -la "$I"
