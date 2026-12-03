# Base image: Official PHP 8.3 with Apache web server pre-installed
FROM php:8.3-apache

# Set the working directory inside the container (Apache's default web root)
WORKDIR /var/www/html

# Copy all project files from the host machine into the container's web root
COPY . /var/www/html

# Prepare the data directory for runtime storage (e.g., uploads, logs, SQLite, etc.):
# 1. mkdir -p: Create the /var/www/html/data folder if it doesn't already exist
# 2. chown -R www-data:www-data: Give ownership to Apache's user & group (www-data)
# 3. chmod -R 775: Grant read/write/execute permissions to owner & group, read/execute to others
RUN mkdir -p /var/www/html/data \
    && chown -R www-data:www-data /var/www/html/data \
    && chmod -R 775 /var/www/html/data

# Document that the container listens on port 80 (default HTTP port for Apache)
EXPOSE 80
