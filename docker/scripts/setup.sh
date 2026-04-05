#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "$SCRIPT_DIR/../.." && pwd)"
CERT_DIR="$PROJECT_ROOT/docker/certs"
HOSTS_TAG="# saas-template"

# Load configuration from root .env (create from .env.example if missing)
if [ ! -f "$PROJECT_ROOT/.env" ]; then
    echo "Creating .env from .env.example..."
    cp "$PROJECT_ROOT/.env.example" "$PROJECT_ROOT/.env"
fi
set -a
source "$PROJECT_ROOT/.env"
set +a

# Apply defaults for any missing values
APP_DOMAIN="${APP_DOMAIN:-saas.test}"
FORWARD_HTTPS_PORT="${FORWARD_HTTPS_PORT:-443}"
FORWARD_MAILPIT_DASHBOARD_PORT="${FORWARD_MAILPIT_DASHBOARD_PORT:-8025}"
DB_DATABASE="${DB_DATABASE:-saas}"
DB_USERNAME="${DB_USERNAME:-sail}"
DB_PASSWORD="${DB_PASSWORD:-secret}"

DOMAINS="api.$APP_DOMAIN vue.$APP_DOMAIN react.$APP_DOMAIN ws.$APP_DOMAIN"

echo "=== SaaS Template Setup ==="
echo ""
echo "Domain: $APP_DOMAIN"
echo "HTTPS port: $FORWARD_HTTPS_PORT"
echo ""

# Step 1: Check prerequisites
echo "Checking prerequisites..."

if ! command -v docker &> /dev/null; then
    echo "ERROR: Docker is not installed. Install Docker Desktop first."
    exit 1
fi

if ! command -v mkcert &> /dev/null; then
    echo "Installing mkcert..."
    if command -v brew &> /dev/null; then
        brew install mkcert nss
    elif command -v apt-get &> /dev/null; then
        sudo apt-get install -y libnss3-tools
        MKCERT_VERSION=$(curl -s https://api.github.com/repos/FiloSottile/mkcert/releases/latest | grep '"tag_name"' | sed -E 's/.*"([^"]+)".*/\1/')
        sudo curl -Lo /usr/local/bin/mkcert "https://github.com/FiloSottile/mkcert/releases/download/${MKCERT_VERSION}/mkcert-${MKCERT_VERSION}-linux-amd64"
        sudo chmod +x /usr/local/bin/mkcert
    else
        echo "ERROR: Cannot install mkcert automatically."
        echo "  macOS: brew install mkcert nss"
        echo "  Linux (apt): sudo apt-get install libnss3-tools && install mkcert from https://github.com/FiloSottile/mkcert/releases"
        echo "  Other:       https://github.com/FiloSottile/mkcert#installation"
        exit 1
    fi
fi

# Step 2: Install mkcert root CA
echo "Installing mkcert root CA (may require sudo)..."
mkcert -install

# Also install CA into login keychain on macOS (Chrome reads both System and login keychains)
if [[ "$OSTYPE" == "darwin"* ]]; then
    CAROOT="$(mkcert -CAROOT)"
    security add-trusted-cert -r trustRoot \
        -k ~/Library/Keychains/login.keychain-db \
        "$CAROOT/rootCA.pem" 2>/dev/null || true
fi

# Step 3: Generate certificates (397 days — Chrome rejects certs > 398 days)
echo "Generating certificates for: $DOMAINS"
mkdir -p "$CERT_DIR"
cd "$CERT_DIR"

# Create a SAN config for openssl
cat > san.cnf <<SANEOF
[req]
distinguished_name = req_dn
req_extensions = v3_req
prompt = no

[req_dn]
O = mkcert development certificate

[v3_req]
subjectAltName = @alt_names
basicConstraints = CA:FALSE
keyUsage = digitalSignature, keyEncipherment
extendedKeyUsage = serverAuth

[alt_names]
DNS.1 = $APP_DOMAIN
DNS.2 = *.$APP_DOMAIN
DNS.3 = localhost
IP.1 = 127.0.0.1
IP.2 = ::1
SANEOF

# Generate key and CSR
openssl genrsa -out cert-key.pem 2048 2>/dev/null
openssl req -new -key cert-key.pem -out cert.csr -config san.cnf 2>/dev/null

# Sign with mkcert CA — 397 days to stay under Chrome's 398-day limit
openssl x509 -req -in cert.csr \
    -CA "$CAROOT/rootCA.pem" \
    -CAkey "$CAROOT/rootCA-key.pem" \
    -CAcreateserial \
    -out cert.pem \
    -days 397 \
    -extensions v3_req \
    -extfile san.cnf 2>/dev/null

# Cleanup temp files
rm -f cert.csr san.cnf

cd "$PROJECT_ROOT"

# Step 4: Add /etc/hosts entries
echo "Adding /etc/hosts entries (requires sudo)..."
for DOMAIN in $DOMAINS; do
    if ! grep -q "$DOMAIN" /etc/hosts; then
        echo "127.0.0.1 $DOMAIN $HOSTS_TAG" | sudo tee -a /etc/hosts > /dev/null
        echo "  Added: $DOMAIN"
    else
        echo "  Exists: $DOMAIN"
    fi
done

# Step 5: Generate backend .env from template
echo "Generating backend/.env..."
# Build port suffix (empty for default 443, :port otherwise)
if [ "$FORWARD_HTTPS_PORT" = "443" ]; then
    PORT_SUFFIX=""
else
    PORT_SUFFIX=":$FORWARD_HTTPS_PORT"
fi
sed \
    -e "s|{{APP_DOMAIN}}|$APP_DOMAIN|g" \
    -e "s|{{PORT_SUFFIX}}|$PORT_SUFFIX|g" \
    -e "s|{{DB_DATABASE}}|$DB_DATABASE|g" \
    -e "s|{{DB_USERNAME}}|$DB_USERNAME|g" \
    -e "s|{{DB_PASSWORD}}|$DB_PASSWORD|g" \
    "$PROJECT_ROOT/backend/.env.example" > "$PROJECT_ROOT/backend/.env"

# Step 6: Build and start Docker containers
echo "Building Docker containers..."
cd "$PROJECT_ROOT"
docker compose build

# Step 7: Install Composer dependencies
echo "Installing Composer dependencies..."
docker compose run --rm php composer install --working-dir=/var/www/html

# Step 8: Install npm dependencies for Vue client
echo "Installing Vue client dependencies..."
docker compose run --rm vue npm install

# Step 9: Install npm dependencies for React client
echo "Installing React client dependencies..."
docker compose run --rm react npm install

# Step 10: Generate Laravel app key
echo "Generating Laravel app key..."
docker compose run --rm php php /var/www/html/artisan key:generate

# Step 11: Run migrations and seed
echo "Running database migrations..."
docker compose up -d pgsql
echo "Waiting for PostgreSQL..."
sleep 3
docker compose run --rm php php /var/www/html/artisan migrate --force
echo "Seeding database..."
docker compose run --rm php php /var/www/html/artisan db:seed --force

# Step 12: Create MinIO default bucket
echo "Creating MinIO storage bucket..."
docker compose up -d minio
echo "Waiting for MinIO..."
sleep 3
docker compose exec minio mc alias set local http://localhost:9000 "${MINIO_ROOT_USER:-minioadmin}" "${MINIO_ROOT_PASSWORD:-minioadmin}" 2>/dev/null || true
docker compose exec minio mc mb local/"${AWS_BUCKET:-saas-uploads}" --ignore-existing 2>/dev/null || true
echo "  Bucket '${AWS_BUCKET:-saas-uploads}' ready"

# Step 13: Stop services (user will start with make dev)
docker compose down

echo ""
echo "=== Setup Complete ==="
echo ""
echo "Start the dev environment:"
echo "  make dev"
echo ""
# Build URL suffix (omit port when using default 443)
if [ "$FORWARD_HTTPS_PORT" = "443" ]; then
    PORT_SUFFIX=""
else
    PORT_SUFFIX=":$FORWARD_HTTPS_PORT"
fi

echo "Access your services:"
echo "  API:       https://api.$APP_DOMAIN$PORT_SUFFIX"
echo "  Vue SPA:   https://vue.$APP_DOMAIN$PORT_SUFFIX"
echo "  React:     https://react.$APP_DOMAIN$PORT_SUFFIX"
echo "  Mailpit:   http://localhost:$FORWARD_MAILPIT_DASHBOARD_PORT"
echo "  MinIO:     http://localhost:${FORWARD_MINIO_CONSOLE_PORT:-9001}"
echo "  pgAdmin:   http://localhost:${FORWARD_PGADMIN_PORT:-5050}"
echo ""
echo "Dev accounts (password: 'password'):"
echo "  User:      user@saas.test"
echo "  Admin:     admin@saas.test (superadmin — Filament access)"
echo ""
