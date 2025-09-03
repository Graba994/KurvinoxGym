# Krok 1: Wybieramy oficjalny, gotowy obraz PHP z serwerem Apache.
# To daje nam od razu działający serwer WWW z obsługą PHP.
FROM php:8.2-apache

# Krok 2: Ustawiamy katalog roboczy wewnątrz kontenera.
# To tutaj będą znajdować się pliki naszej aplikacji.
WORKDIR /var/www/html

# Krok 3: Kopiujemy wszystkie pliki z folderu, w którym jest Dockerfile (czyli z KurvinoxGym/)
# do katalogu roboczego w kontenerze (/var/www/html).
COPY . /var/www/html/

# Krok 4: To jest kluczowy krok dla uprawnień!
# Serwer Apache wewnątrz kontenera działa jako użytkownik 'www-data'.
# Musimy nadać mu uprawnienia do zapisu w folderze 'data', aby mógł tworzyć i modyfikować pliki JSON.
# Robimy to, zmieniając właściciela tego folderu.
RUN chown -R www-data:www-data /var/www/html/data