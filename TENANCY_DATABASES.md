# Historische Tenant-Datenbanken

Die Anwendung verwendet eine Datenbank pro Installation. Die fruehere Trennung in zentrale und Tenant-Datenbanken ist entfernt.

Die separate, nicht automatisch ausgefuehrte Datenkonsolidierung ist in `docs/single-database-migration.md` dokumentiert. Sie erfordert Backups, einen Testimport und eine fachliche Validierung, bevor alte Datenbanken ausser Betrieb genommen werden.
