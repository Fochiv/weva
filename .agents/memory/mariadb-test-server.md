---
name: MariaDB test server in the Replit sandbox
description: Notes on running temporary MariaDB compatibility tests when database initialization is restricted.
---

`mariadb-install-db` can exit non-zero in the Replit sandbox while trying to change ownership in the Nix store or access a transient `/proc` file descriptor. The partially created test directory may still be usable by `mariadbd` with `--skip-grant-tables`; check server readiness before deciding initialization is irrecoverable.

**Why:** The project must be exercised against MySQL-compatible behavior without adding a database dependency to the application or touching its real SQLite data.

**How to apply:** Use a disposable `/tmp` data directory, a separate test database and port, and remove the temporary server, data, and system package after testing.
