#!/bin/sh

if [ $# -lt 1 ]; then
    echo "Usage: $0 tt0110912"
    exit 1
fi

MOVIE_ID="$1"
API_KEY="1a911adb"

MOVIE_TITLE=$(curl -s "https://www.omdbapi.com/?i=${MOVIE_ID}&apikey=${API_KEY}" | \
              sed -n 's/.*"Title":"\([^"]*\)".*/\1/p')

if [ -n "$MOVIE_TITLE" ]; then
    echo "Movie title: $MOVIE_TITLE"
else
    echo "Error loading (invalid key or limit)."
fi