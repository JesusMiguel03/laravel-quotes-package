#!/bin/sh

set -e

PACKAGE_DIR="/package"
APP_DIR="/var/www/html"

# Step 1: Create fresh Laravel application if not exists
if [ ! -f "$APP_DIR/artisan" ]; then
    echo "[Creating fresh Laravel application]..."
    composer create-project laravel/laravel:"^12.0" "$APP_DIR" --no-interaction --prefer-dist
    
    cd "$APP_DIR"
    
    # Step 2: Configure composer to use local package
    echo "[Linking local package]..."
    composer config repositories.local path "$PACKAGE_DIR"
    composer config minimum-stability dev
    composer config prefer-stable true
    
    # Step 3: Require the package
    composer require jesusdefreitas/quotes-package:@dev --no-interaction --update-with-all-dependencies
    
    # Step 4: Environment setup
    echo "[Configuring environment]..."
    cp .env.example .env
    php artisan key:generate
    
    # Configure for testing
    sed -i 's/APP_ENV=local/APP_ENV=testing/' .env
    sed -i 's/APP_URL=http:\/\/localhost/APP_URL=http:\/\/localhost:8080/' .env
    sed -i 's/CACHE_DRIVER=file/CACHE_DRIVER=array/' .env
    sed -i 's/SESSION_DRIVER=file/SESSION_DRIVER=array/' .env
    
    # Add TEST_MODE to .env
    echo "TEST_MODE=interactive" >> .env
    
    # Step 5: Install PestPHP
    echo "[Installing PestPHP]..."
    composer require pestphp/pest:"^3.0" --dev --no-interaction --with-all-dependencies
    composer require pestphp/pest-plugin-laravel:"^3.0" --dev --no-interaction --with-all-dependencies

    # Initialize Pest
    ./vendor/bin/pest --init
    
    # Step 6: Publish package assets
    echo "[Publishing package assets]..."
    php artisan vendor:publish --provider="Jesusdefreitas\QuotesPackage\Providers\QuoteServiceProvider" --tag="quotes-config" --force 2>/dev/null || true
    php artisan vendor:publish --provider="Jesusdefreitas\QuotesPackage\Providers\QuoteServiceProvider" --tag="quotes-views" --force 2>/dev/null || true
    
    # Step 7: Build frontend assets
    echo "[Building frontend assets]..."
    cd "$PACKAGE_DIR"
    
    # Install npm dependencies and build (if package.json exists)
    if [ -f "package.json" ]; then
        npm install
        npm run build
        
        # Copy built assets to Laravel public directory
        mkdir -p "$APP_DIR/public/vendor/quotes"
        cp -r "$PACKAGE_DIR/dist/"* "$APP_DIR/public/vendor/quotes/" 2>/dev/null || true
    fi

    # Step 8: Copy test files
    echo "[Setting up test environment]..."
    
    # Return to app directory
    cd "$APP_DIR"
    
    # Create test directory structure
    mkdir -p "$APP_DIR/tests/Unit"
    mkdir -p "$APP_DIR/tests/Feature"
    
    # Copy package tests if they exist
    if [ -d "$PACKAGE_DIR/tests" ]; then
        echo "[Copying package tests]..."
        
        # Copy unit tests
        if [ -d "$PACKAGE_DIR/tests/Unit" ]; then
            cp -r "$PACKAGE_DIR/tests/Unit/"* "$APP_DIR/tests/Unit/" 2>/dev/null || true
        fi
        
        # Copy feature tests
        if [ -d "$PACKAGE_DIR/tests/Feature" ]; then
            cp -r "$PACKAGE_DIR/tests/Feature/"* "$APP_DIR/tests/Feature/" 2>/dev/null || true
        fi
        
        # Copy any other test files
        find "$PACKAGE_DIR/tests" -maxdepth 1 -name "*.php" -exec cp {} "$APP_DIR/tests/" \; 2>/dev/null || true
    fi

    # Step 9: Configure PHPUnit/Pest
    echo "[Configuring test environment]..."
    
    # Create/update phpunit.xml with TEST_MODE=interactive
    cat > "$APP_DIR/phpunit.xml" << 'EOF'
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="https://schema.phpunit.de/10.5/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         colors="true"
         cacheDirectory=".phpunit.cache">
    <testsuites>
        <testsuite name="Pest">
            <directory>tests</directory>
        </testsuite>
    </testsuites>
    <php>
        <env name="APP_ENV" value="testing"/>
        <env name="CACHE_DRIVER" value="array"/>
        <env name="TEST_MODE" value="interactive"/>
    </php>
    <source>
        <include>
            <directory>src</directory>
        </include>
    </source>
</phpunit>
EOF

    # Update Pest.php to include your package's test namespace
    cat > "$APP_DIR/tests/Pest.php" << 'EOF'
<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
*/

uses(Tests\TestCase::class)->in('Feature', 'Unit');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

// Custom expectation for quotes
expect()->extend('toBeValidQuote', function () {
    return $this->toHaveKeys(['id', 'quote', 'author'])
                 ->id->toBeInt()
                 ->quote->toBeString()
                 ->author->toBeString();
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
*/

function createMockQuote($id = 1, $quote = 'Test quote', $author = 'Test author'): array
{
    return [
        'id' => $id,
        'quote' => $quote,
        'author' => $author,
    ];
}
EOF

    # Update composer.json to include tests in autoload-dev
    echo "[Updating composer.json autoload-dev]..."
    
    php -r "
        \$composerJson = json_decode(file_get_contents('composer.json'), true);
        
        // Add autoload-dev if it doesn't exist
        if (!isset(\$composerJson['autoload-dev'])) {
            \$composerJson['autoload-dev'] = [];
        }
        
        // Add psr-4 for Tests namespace
        if (!isset(\$composerJson['autoload-dev']['psr-4'])) {
            \$composerJson['autoload-dev']['psr-4'] = [];
        }
        
        \$composerJson['autoload-dev']['psr-4']['Tests\\\\'] = 'tests/';
        
        // Add test scripts
        if (!isset(\$composerJson['scripts'])) {
            \$composerJson['scripts'] = [];
        }
        
        \$composerJson['scripts']['test'] = 'pest';
        \$composerJson['scripts']['test-coverage'] = 'pest --coverage';
        \$composerJson['scripts']['test-interactive'] = 'pest --test-mode=interactive';
        
        // Write back to composer.json
        file_put_contents('composer.json', json_encode(\$composerJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        
        echo '[composer.json updated successfully]\n';
    "

    echo "\n";
    
    # Dump autoloader
    echo "[Dumping autoloader]..."
    composer dump-autoload
    
    # Create storage link
    php artisan storage:link
    
    echo "[Setup complete!]"
    echo "[You can now run tests with: php artisan test]"
fi

# Ensure we're in the app directory
cd "$APP_DIR"

# Start Laravel development server
echo "[Starting server on http://localhost:8080]"
php artisan serve --host=0.0.0.0 --port=8080
