#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "$SCRIPT_DIR/../.." && pwd)"
CERT_DIR="$PROJECT_ROOT/docker/certs"
HOSTS_TAG="# saas-template"

echo "=== SaaS Template Cleanup ==="
echo ""

# Step 1: Stop and remove Docker containers and volumes
echo "Stopping Docker containers..."
cd "$PROJECT_ROOT"
docker compose down -v --remove-orphans 2>/dev/null || true

# Step 2: Remove /etc/hosts entries (only entries tagged by this project)
echo "Removing /etc/hosts entries (requires sudo)..."
if grep -q "$HOSTS_TAG" /etc/hosts; then
    sudo sed -i.bak "/$HOSTS_TAG/d" /etc/hosts
    sudo rm -f /etc/hosts.bak
    echo "  Removed tagged entries"
else
    echo "  No tagged entries found"
fi

# Step 3: Remove generated certificates
echo "Removing certificates..."
rm -rf "$CERT_DIR"/*.pem
echo "  Removed certificates from docker/certs/"

# Step 4: Remove built Docker images
echo "Removing Docker images..."
docker compose down --rmi local 2>/dev/null || true

echo ""
echo "=== Cleanup Complete ==="
echo ""
echo "Host machine restored. Manual steps if needed:"
echo "  - Run 'mkcert -uninstall' to remove the root CA"
echo "  - Verify /etc/hosts: grep saas-template /etc/hosts"
echo ""
