# TEST FOR DEVELOPERS

## Task 1

Behem praci na ukolu cislo 1 me zaujala cloudfare protection na imdb.com (WAF). Zabavne bylo,
ze zadani ukolu v podstate porusuje smluvni podminky pouzivani imdb.com ( machine scrapping ), nicmene
existuji legalni alternativy pro splneni tohoto ukolu. Rovnou preskocime prime tahani obsahu pres CURL nebo podobne
nastroje (WAF protection, legal issues). Varianta vhodna pro nasazeni pro intenzivni pouzivani je pouzivani oficialniho imdb API ( pres AZURE , pouze placene nebo trial ). Dalsi variantou ktera pracuje primo nad datasetem imdb.com je omdb API ktere je vhodne pro testovaci ucely, osobni pouziti ci presentacni ucely ( jednoducha registrace , 1000 denni limit pouziti proto jsem jej take zvolil ). Pak muzeme napriklad pouzit databazi the movie database (tmdb) , ale tam jsem si 
jisty pouze shodou id filmu pokud existuji v obou datasetech. Dalsi moznou a efektivni cestou by bylo napsani python scriptu s pouzidim cloudfare, coz by ovsem nesplnovalo zadani POSIX compliant bash scriptu.

## Task 2

Pri cteni zadani pro druhy ukol me pobavilo ,ze zadanim je genericky paginator napsany v PHP ale v kriteriich hodnoceni je i 
kvalita a prehlednost UX, tak jsem pridal i UX ( Musim priznat, ze zde jsem lehce pouzil AI pro mock vzhledu a funkcionality, pevne verim, ze to neni problem diky absenci pozadavku UX v zadani tasku. Pokud by byl problem ze na UX jsem pracoval s AI, mohu ho vypracovat "rucne". AI jsem take pouzil na generovani README, generovani poli pro testovani a castecne na psani testu). Pridal jsem moznosti pro sortovani a searchovani v paginatoru a moznost pouziti vice paginatoru na jedne strance. Take jsem pridal dark/light mode prepinac (z osobnich duvodu :)

### Dalsi featury ktere se nabizeji

- Lokalizace
- Sablony pro sloupec / radek / kontejner
- V pripade uzivatelu a autorizace i uzivatelske preference pro strankovani
- Ukladani nastaveni strankovani do cookies...
- Konfigurace poradi sloupcu
- Konfigurace presence sloupcu

### Poznamky k implementaci

- Jako prostredi jsem zvolil PHP 8.3 + composer (pouzivam ho na yaml parsing ) nebo volitelne Docker ( preferovano )
- Pridal jsem jednoduchy Makefile s targety
- - build
- - up
- - down
- - rebuild(down,build,up)
- - phpstan
- - pint
- - test
- - coverage ( test with code coverage )
- Zdrojovy kod je dostupny na https://github.com/PavelPerna/job_interview_2 , pripadne v obsahu nadrazeneho archivu
- Automaticke nastroje
- - PHPSTAN(staticka analyza)
- - PINT(PHP linter)
- Testy: spusteni pres `make test`
- Coverage: spusteni pres `make coverage` (98%)
- sporne principy
- - (ISP) Zadne interface — nedostatek, ale pro tento rozsah YAGNI.
- - (DIP) DatasetController prijima Config jako konkretni class. Interface by byl zbytecny pro 1 implementaci.


