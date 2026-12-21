#!/bin/sh
set -eu

container=${1:?Start the API before syncing IDE sources}
image=$(docker inspect --format '{{.Image}}' "$container")
cache=.bootgly-ide
if [ -f "$cache/Bootgly/Bootgly/WPI.php" ] && [ -f "$cache/Web/Web/API/Action.php" ] &&
   [ -f "$cache/.image" ] && [ "$(cat "$cache/.image")" = "$image" ]; then
   echo "Bootgly IDE sources are current."
   exit 0
fi

# Stage the entire snapshot before replacing the previous image's sources.
tmp=$(mktemp -d .bootgly-ide.tmp.XXXXXX)
cleanup() {
   if [ -d "$tmp/previous" ] && [ ! -e "$cache" ]; then
      mv "$tmp/previous" "$cache" || return 1
   fi
   rm -rf "$tmp"
}
trap cleanup EXIT
mkdir "$tmp/new"
docker exec -w /bootgly "$container" sh -ec '
   find Bootgly/Bootgly Web/Web -type f -name "*.php" \
      ! -path "*/tests/*" ! -path "*/commands/templates/*" | tar -cf - -T -
' > "$tmp/sources.tar"
tar -xf "$tmp/sources.tar" -C "$tmp/new"
test -f "$tmp/new/Bootgly/Bootgly/WPI.php"
test -f "$tmp/new/Web/Web/API/Action.php"
echo "$image" > "$tmp/new/.image"

if [ -d "$cache" ]; then
   mv "$cache" "$tmp/previous"
fi
mv "$tmp/new" "$cache"
echo "Updated Bootgly IDE sources."
