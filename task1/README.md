# IMDB Title Scrapper

## Assignment

Write a simple Bash script that retrieves data from IMDb (imdb.com).

* Accepts a movie ID as a command-line argument.
* Fetches the corresponding IMDb page.
* Parses the response content.
* Returns the movie title.

## Analysis

Writing aa title scrapper for imdb.com using curl, wget or http tools is basicaly violation of imdb rules, so
there are other legal possibilities:

* Official IMDB API
    Suitable for intensive/professional usage, big projects and solutions ( PAID )
* OMDB API / Other official API's build on top of IMDB dataset
    Suitable for small projects , personal usage and so ( up to 1000 requests per day FREE )
* TMDB ( The Movie database )
    FREE as well, better limits, uses the same movie ID ( rest is not reliable )
* ...

## Solution

 I have chosen OMDB API for implementation of our interview test

## Dependencies

* `curl` — HTTP request to OMDB API
* `sed` — JSON response parsing (POSIX)
* POSIX-compatible shell (`sh`)

> API key `1a911adb` is hardcoded in `title.sh` (free tier, 1000 requests/day limit).

## Usage

```sh
# Single movie title by IMDB ID
./title.sh tt0110912

# Batch — one IMDB ID per line in a file
./test.sh titles.txt
```

## Files

* test.sh  - takes file as an argument , file have to contain list of imdb movie ids separated by newline ( each title on separate line )
* titles.txt - testing file with 20 titles 
* title.sh - the scrapper script itself ( takes movie id as parameter)
