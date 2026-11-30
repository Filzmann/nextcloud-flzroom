# Store-Delivery Evidence – Filzmann Rooms (ROOM-STORE-08)

Stand: 30. November 2026

## 1. Zertifikat
- Zertifikats-PR nextcloud/app-certificate-requests #1507 MERGED am 2026-11-30, Checks grün (validate-csr-cn, validate-folders, DCO).
- Zertifikat `~/.nextcloud/certificates/flzrooms.crt`, CN=flzrooms, gültig bis 2037-03-07, chmod 600. Signing-Key für flzrooms ist `~/.nextcloud/certificates/flzroom.key` (Legacy-Name, Modulus-Match verifiziert). Niemals Keys in Repo/Doku.

## 2. Signiertes Store-Paket
- Paket: `/tmp/storesign/dist/flzrooms-store-flzrooms-store-1-signed.tar.gz` (Repo-Stand Commit 86732bb, Version 0.13.1-rc.1 aus `appinfo/info.xml`)
- SHA-256: `f05ac921881a084189b8472f1d4c35683b3c6d3ee1009c42794db86a4f5787be`
- Signierung: reproduzierbarer Build (`scripts/build-app-store-candidate.sh` + `create-reproducible-tar-gz.sh`, `SOURCE_DATE_EPOCH`=Commit-Zeit), dann in DDEV (nextcloud-dev) `ddev exec -d /var/www/html/html php occ integrity:sign-app --path=... --privateKey=... --certificate=...` (NC 35 hat kein `appstore:sign`), `signature.json` zurück ins Paket, repack. Keine Schlüssel im Repo/Workflow.

## 3. GitHub-Release (Download-Quelle für den Store)
- Release-Tag `store-1` in Filzmann/nextcloud-flzrooms: https://github.com/Filzmann/nextcloud-flzrooms/releases/download/store-1/flzrooms-store-flzrooms-store-1-signed.tar.gz
- Download-URL per curl verifiziert: HTTP 200 am 2026-11-30.
- Release-Signatur (base64 sha512, `openssl dgst -sha512 -sign <key> <tar.gz> | openssl base64 -A`): lag in `/tmp/sig-flzrooms.txt`, öffentlich einsehbar im Store-API-Feld `releases[].signature`.

## 4. Store-Registrierung und -Freigabe
- App registriert über https://apps.nextcloud.com/developer/apps/new (App-ID `flzrooms`, Zertifikat + ID-Signatur `echo -n "flzrooms" | openssl dgst -sha512 -sign <key> | openssl base64 -A`).
- Store-Seite: https://apps.nextcloud.com/apps/flzrooms → HTTP 200 am 2026-11-30.
- Öffentliche Store-API https://apps.nextcloud.com/api/v1/apps.json listet flzrooms mit Release `version=0.13.1-rc.1`, `rawPlatformVersionSpec` `">=33 <=35"`, `licenses=["agpl"]`, `isNightly=false`, `signatureDigest=sha512`, `created=2026-11-30T15:58:14.327853Z`.
- Freigabe-Zeitpunkt: 2026-11-30T15:58:14.327853Z (Eintrag in apps.json = freigegeben).

## 5. Nightly vs. Stable
- Aktuelles Release ist `isNightly=false` → Stable-Kanal. Nightly-/Dev-Kanal später über separat freigegebene Nightly-Releases (Store-UI-Kennzeichnung bzw. Dev-Versionsschema); noch nicht eingerichtet, bewusst offen.

## 6. Reproduktionsbefehle

### Zertifikat
```bash
# Zertifikats-PR mergen und Checks prüfen
gh pr view 1507 --repo nextcloud/app-certificate-requests --json state,statusCheckRollup --jq '{state, checks: [.statusCheckRollup[] | select(.name | test("validate-csr-cn|validate-folders|DCO")) | {name, conclusion}]}'

# Zertifikat prüfen
openssl x509 -in ~/.nextcloud/certificates/flzrooms.crt -noout -subject -enddate
openssl x509 -in ~/.nextcloud/certificates/flzrooms.crt -noout -modulus | openssl md5
openssl rsa -in ~/.nextcloud/certificates/flzroom.key -noout -modulus | openssl md5

# Dateiberechtigungen
stat -c '%a %n' ~/.nextcloud/certificates/flzrooms.crt
```

### Signiertes Store-Paket
```bash
# Reproduzierbaren Build erstellen
bash scripts/build-app-store-candidate.sh --app flzrooms --label flzrooms-store-1 --commit 86732bb
SOURCE_DATE_EPOCH=$(git show -s --format=%ct 86732bb) bash scripts/create-reproducible-tar-gz.sh

# Signierung in DDEV
cp /tmp/storesign/dist/flzrooms-store-flzrooms-store-1.tar.gz /var/www/html/html/custom_apps/
ddev exec -d /var/www/html/html php occ integrity:sign-app \
  --path=/var/www/html/html/custom_apps/flzrooms-store-flzrooms-store-1.tar.gz \
  --privateKey=~/.nextcloud/certificates/flzroom.key \
  --certificate=~/.nextcloud/certificates/flzrooms.crt

# Paket mit Signatur reproduzierbar repacken (signature.json liegt nach dem Signieren im Paket)
cd /tmp/storesign/dist
SOURCE_DATE_EPOCH=$(git -C /home/filzmann/projects/br-nextcloud-apps/flzroom show -s --format=%ct 86732bb) \
  bash /home/filzmann/projects/br-nextcloud-apps/scripts/create-reproducible-tar-gz.sh

# SHA-256 prüfen
sha256sum /tmp/storesign/dist/flzrooms-store-flzrooms-store-1-signed.tar.gz
```

### GitHub-Release
```bash
# Release erstellen
gh release create store-1 --repo Filzmann/nextcloud-flzrooms --title "flzrooms store-1" --notes "Signed store package (AGPL)" \
  /tmp/storesign/dist/flzrooms-store-flzrooms-store-1-signed.tar.gz

# Download-URL verifizieren
curl -I https://github.com/Filzmann/nextcloud-flzrooms/releases/download/store-1/flzrooms-store-flzrooms-store-1-signed.tar.gz

# Release-Signatur erstellen
openssl dgst -sha512 -sign ~/.nextcloud/certificates/flzroom.key \
  /tmp/storesign/dist/flzrooms-store-flzrooms-store-1-signed.tar.gz | \
  openssl base64 -A > /tmp/sig-flzrooms.txt
```

### Store-Registrierung
```bash
# App-ID-Signatur erstellen
echo -n "flzrooms" | openssl dgst -sha512 -sign ~/.nextcloud/certificates/flzroom.key | openssl base64 -A

# Store-API prüfen
curl -s https://apps.nextcloud.com/api/v1/apps.json | jq '.[] | select(.id == "flzrooms")'

# Store-Seite prüfen
curl -I https://apps.nextcloud.com/apps/flzrooms
```
