#!/bin/bash

# NexaBot Production Setup Script
# Usage: bash setup.sh

set -e

echo "🚀 NexaBot Production Setup Script"
echo "===================================="
echo ""

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Check if Docker is running
echo -e "${YELLOW}Checking Docker status...${NC}"
if ! docker ps > /dev/null 2>&1; then
    echo -e "${RED}✗ Docker is not running${NC}"
    exit 1
fi
echo -e "${GREEN}✓ Docker is running${NC}"

# Check if containers exist
echo -e "${YELLOW}Checking containers...${NC}"
if ! docker ps -a | grep -q nexabot-app; then
    echo -e "${RED}✗ nexabot-app container not found${NC}"
    exit 1
fi
if ! docker ps -a | grep -q mariadb; then
    echo -e "${RED}✗ mariadb container not found${NC}"
    exit 1
fi
echo -e "${GREEN}✓ All containers found${NC}"

# Step 1: Install PHP dependencies
echo ""
echo -e "${YELLOW}Step 1: Installing PHP dependencies...${NC}"
docker exec nexabot-app composer install --no-dev --optimize-autoloader
echo -e "${GREEN}✓ PHP dependencies installed${NC}"

# Step 2: Install Node dependencies
echo ""
echo -e "${YELLOW}Step 2: Installing Node dependencies...${NC}"
docker exec nexabot-app npm install --legacy-peer-deps
echo -e "${GREEN}✓ Node dependencies installed${NC}"

# Step 3: Generate app key
echo ""
echo -e "${YELLOW}Step 3: Generating application key...${NC}"
docker exec nexabot-app php artisan key:generate --force
echo -e "${GREEN}✓ Application key generated${NC}"

# Step 4: Run migrations
echo ""
echo -e "${YELLOW}Step 4: Running database migrations...${NC}"
docker exec nexabot-app php artisan migrate --force
echo -e "${GREEN}✓ Database migrations completed${NC}"

# Step 5: Seed database
echo ""
echo -e "${YELLOW}Step 5: Seeding database...${NC}"
docker exec nexabot-app php artisan db:seed --class=PackageSeeder
echo -e "${GREEN}✓ Database seeded${NC}"

# Step 6: Create storage symlink
echo ""
echo -e "${YELLOW}Step 6: Creating storage symlink...${NC}"
docker exec nexabot-app php artisan storage:link --force
echo -e "${GREEN}✓ Storage symlink created${NC}"

# Step 7: Build frontend assets
echo ""
echo -e "${YELLOW}Step 7: Building frontend assets...${NC}"
docker exec nexabot-app npm run build
echo -e "${GREEN}✓ Frontend assets built${NC}"

# Step 8: Cache configuration
echo ""
echo -e "${YELLOW}Step 8: Caching configuration...${NC}"
docker exec nexabot-app php artisan config:cache
docker exec nexabot-app php artisan route:cache
docker exec nexabot-app php artisan view:cache
echo -e "${GREEN}✓ Configuration cached${NC}"

# Step 9: Optimize autoloader
echo ""
echo -e "${YELLOW}Step 9: Optimizing autoloader...${NC}"
docker exec nexabot-app composer dump-autoload --optimize
echo -e "${GREEN}✓ Autoloader optimized${NC}"

# Step 10: Set permissions
echo ""
echo -e "${YELLOW}Step 10: Setting file permissions...${NC}"
docker exec nexabot-app chmod -R 755 storage bootstrap
docker exec nexabot-app chmod -R 775 storage/logs storage/framework/cache
echo -e "${GREEN}✓ File permissions set${NC}"

# Summary
echo ""
echo -e "${GREEN}✅ NexaBot Setup Complete!${NC}"
echo ""
echo "Next steps:"
echo "1. Configure .env variables (if not already configured)"
echo "2. Start queue worker: docker exec nexabot-app php artisan queue:work"
echo "3. Access dashboard: http://localhost:8000"
echo ""
echo "Useful commands:"
echo "  Tinker REPL:       docker exec -it nexabot-app php artisan tinker"
echo "  View logs:         docker logs -f nexabot-app"
echo "  Queue worker:      docker exec nexabot-app php artisan queue:work --timeout=60"
echo "  Clear cache:       docker exec nexabot-app php artisan cache:clear"
echo "  Migration status:  docker exec nexabot-app php artisan migrate:status"
echo ""
