# Image officielle : PHP 8.2 avec le serveur web Apache.
FROM php:8.2-apache

# libpq-dev sert à compiler le pilote PostgreSQL ; la liste des paquets est effacée pour alléger l'image.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && rm -rf /var/lib/apt/lists/*

# Compile et active le pilote PDO de PostgreSQL, absent de l'image officielle.
RUN docker-php-ext-install pdo_pgsql

# Désactive le listage des répertoires : un dossier sans index répond 404 au lieu d'afficher ses fichiers.
RUN a2dismod -f autoindex

# Masque la version d'Apache et le système dans les réponses ; grep arrête la construction si une ligne n'a pas été remplacée.
RUN sed -i -E 's/^ServerTokens .*/ServerTokens Prod/; s/^ServerSignature .*/ServerSignature Off/' /etc/apache2/conf-available/security.conf \
    && grep -q '^ServerTokens Prod$' /etc/apache2/conf-available/security.conf \
    && grep -q '^ServerSignature Off$' /etc/apache2/conf-available/security.conf

# Seul site/ est copié dans le dossier public d'Apache : sql/ et scripts/ restent inaccessibles depuis le web.
COPY site/ /var/www/html/
# Masque la version de PHP dans l'en-tête X-Powered-By.
RUN echo "expose_php = Off" > /usr/local/etc/php/conf.d/expose.ini
