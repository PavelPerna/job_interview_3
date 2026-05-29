#!/bin/sh

if [ $# -lt 1 ] || [ ! -s "$1" ]; then
    echo "Chyba: Soubor neexistuje nebo je prázdný" >&2
    exit 1
fi

while IFS= read -r line || [ -n "$line" ]; do
    ID=$(echo "$line" | sed 's/^[[:space:]]*//;s/[[:space:]]*$//')
    [ -n "$ID" ] && ./title.sh "$ID"
done < "$1"