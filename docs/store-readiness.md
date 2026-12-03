# Store-Readiness und Umbenennungsmatrix (ROOM-STORE-01/02)

Stand: 27. November 2026. Erhoben als Grundlage für das Rebranding zu
**Filzmann Rooms**; die zeitabhängigen Store-Vorgaben werden vor jedem Release
Candidate erneut gegen die offiziellen Quellen verifiziert.

## Offizielle Store-Anforderungen (Quellen, abgerufen 27.11.2026)

- Nextcloud App Store Rules / Publishing: <https://docs.nextcloud.com/server/stable/developer_manual/app/publishing.html>
- App Developer Guide (appstore): <https://github.com/nextcloud/appstore/blob/master/docs/developer.rst>

Kernvorgaben daraus:

- App-ID: eindeutig, lowercase, alphanumerisch (Start mit Buchstabe); sichtbarer
  Name und Beschreibung in `info.xml` vollständig und korrekt.
- Lizenz muss App-Store-kompatibel sein (AGPL wie bisher).
- Paket als Archiv (tar.gz) aus genau einer App-Wurzel; keine Entwicklungsdateien,
  Secrets oder privaten Schlüssel; `info.xml` valide und vollständig.
- Code-Signing über Nextcloud-Zertifikat (`occ appstore:register`/`sign`) —
  erst als eigener späterer Freigabeschritt (ROOM-STORE-08), hier nur vorbereitet.
- Review-Prozess des App Store; Alpha/Beta-Kanäle möglich.
- Unterstützte Nextcloud-Versionen in `info.xml` (`min-version`/`max-version`)
  gemäß belegter Kompatibilitätsmatrix.

## Umbenennungsmatrix (festgelegt 27.11.2026)

| Objekt | heute | Ziel |
| --- | --- | --- |
| App-ID | `flzrooms` | `flzrooms` |
| Sichtbarer Name | Filzmann Rooms | **Filzmann Rooms** |
| PHP-Namespace | `OCA\FlzRooms` | `OCA\FlzRooms` |
| JS-Global | `OCA.FlzRooms` / `window.FlzRooms` | `OCA.FlzRooms` |
| CSS/DOM-Präfix | `flz-room-*` | `flz-rooms-*` |
| Routen | `/apps/flzrooms/...` | `/apps/flzrooms/...` |
| l10n-Domain | `flzrooms` | `flzrooms` |
| AppConfig-/Config-Keys | `flzrooms_*` | `flzrooms_*` |
| occ-Kommandos | `flzrooms:*` | `flzrooms:*` |
| Repositorium/Archiv | `nextcloud-flzrooms` | `nextcloud-flzrooms` (Umbenennung als eigener Schritt) |

Inventar: 87 produktive Dateien (ohne tests) tragen heute `flzrooms`/`FlzRooms`/
`Flzroom`-Bezüge; CSS/JS zusätzlich `flz-room`-Präfixe. Erhaltungsbedarf:
Entwicklungsphase ohne produktiven Bestand — Fresh Install/Reinstall ist der
kanonische Weg; Rückbau = Reinstall auf Ziel-ID. Consumer anderer Repositories
werden nur in jeweils separat freigegebenen Aufträgen angepasst (ROOM-STORE-04).

## Umsetzungsstand ROOM-STORE-04 (29.11.2026)

Die Matrix wurde im Repo `flzroom` (Branch `feat/rebrand-flzrooms`)
vollständig umgesetzt: App-ID `flzrooms`, Name „Filzmann Rooms“, Namespace
`FlzRooms`, JS-Global `OCA.FlzRooms`, Routen `/apps/flzrooms/...`,
l10n-Domain `flzrooms`, Config-Keys `flzrooms_*`, occ `flzrooms:*`,
Kategorie-A-Bundle neu gebaut. Ebenfalls umbenannt (öffentliche Verträge,
Freigabe Simon): Risk-Scope `flzrooms.secretariat_foreign_booking_intervention`,
Providerlabel `flzrooms:RoomAccessService`, privacy-`processing_id`s mit
Präfix `flzrooms.`. **Ausnahmen (bewusst nicht umbenannt):**
DB-Tabellen `flz_room_*` (interne Identifier, keine Produktidentität),
CSS-/DOM-Präfix `flz-room-*`,
Repo-/Archivname `nextcloud-flzrooms` (eigener Schritt), Verzeichnisname,
DDEV-Mount.
Consumer-Folgeaufgaben siehe ROADMAP.md.

## DDEV-Verifikation des Mount-/App-ID-Wechsels (29.11.2026)

Nach `ddev restart` mit umgestelltem Mount (`docker inspect`: Host `…/flzroom`
→ Container `/var/www/html/html/custom_apps/flzrooms`):

- `occ app:list` zeigt `flzrooms: 0.13.1-rc.1` (disabled); alte ID `flzroom` nicht mehr gelistet.
- `occ app:enable flzrooms` frisch erfolgreich (Migrationen liefen fehlerfrei), `occ status`: NC 35.0.3, `needsDbUpgrade: false`.
- App-Route `https://nextcloud-dev.ddev.site/apps/flzrooms/` → HTTP 401 (Route registriert, Auth greift).
- Statische Assets über HTTPS mit korrektem Content-Type: `/custom_apps/flzrooms/css/style.css` → 200 `text/css`; `/custom_apps/flzrooms/js/main.js` und `js/admin.js` → 200 `text/javascript`.

## Store-Kandidat rc-gate-2026-12-03 (03.12.2026)

`scripts/build-app-store-candidate.sh --app flzrooms --label rc-gate-2026-12-03`
aus sauberem Commit 59951c5: alle Maschinenprüfungen OK (Archivwurzel
`flzrooms/` = App-ID, keine Entwicklungsdateien, AGPL-Lizenz, l10n-Kataloge,
kein LocalBase-Bezug, Handbuch-Vertrag vollständig, PHP-Lint, Handbuch-PDF
im Paket, Bilder seitenhoch skaliert). Artefakt + Evidence:
`dist/flzrooms-store-rc-gate-2026-12-03.tar.gz(.evidence.json)`.
Das Builder-Skript löst `--app` inzwischen über `config/workspace-repositories.tsv`
auf (App-ID `flzrooms` ↔ Repo-Pfad `flzroom`). Processing-IDs sind wieder
schema-konform ohne Punkt-Präfix (siehe CHANGELOG Unreleased).
