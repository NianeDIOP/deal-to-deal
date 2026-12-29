#!/usr/bin/env bash
# Écrit la liste des adresses de Cloudflare pour que Nginx retrouve la vraie adresse des visiteurs.
set -euo pipefail
OUT=/etc/nginx/snippets/cloudflare-ip.conf
TMP="$(mktemp)"
{
    echo "# Adresses Cloudflare, mises à jour le $(date +%F)"
    for list in ips-v4 ips-v6; do
        curl -fsS "https://www.cloudflare.com/$list" | while read -r range; do
            [[ -n "$range" ]] && echo "set_real_ip_from $range;"
        done
    done
    echo "real_ip_header CF-Connecting-IP;"
} > "$TMP"
# Liste vide (Cloudflare injoignable) : on garde l'ancienne.
if grep -q set_real_ip_from "$TMP"; then
    install -D -m 0644 "$TMP" "$OUT"
fi
rm -f "$TMP"
