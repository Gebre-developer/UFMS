
FROM php:8.4-cli

# Install PostgreSQL support
RUN apt-get update && apt-get install -y libpq-dev \
    && docker-php-ext-install pdo_pgsql pgsql \
    && rm -rf /var/lib/apt/lists/*

# Set project directory
WORKDIR /app

# Copy backend files
COPY backend/ ./backend/

# Render will provide the PORT variable
EXPOSE 10000

# Start the PHP server
CMD ["sh", "-c", "php -S 0.0.0.0:${PORT:-10000} -t backend backend/index.php"]
