---
paths:
  - "src/Content/Scan/**"
  - "**/*Scan*"
  - "**/*scan*"
  - "**/*GenerateStripTypes*"
  - "**/*GeneratedStripTypes*"
---
# Scan

Rules for the scan of a rendered site and for generating the strip types it proposes.

- The scan endpoints (`made-cms/scan/*`) open only for an admin at `APP_ENV=local` (`EnsureScanAccess`, `CheckScanAccess`); the scan has no `Screen` case.
- `Content\Scan` reads markup only (`Dom\HTMLDocument`, never computed styles), is deterministic and never writes (`tests/Arch/ScanTest.php`). `CombinePageScans` is the only place for what needs every instance, `ScanResult` the one form later steps build on (`docs/scanresultaat.md` changes with it, `ScanResultDocumentTest`), `ScannedStripType` the one mapping to the field API.
- The level of a heading and an `<em>` in it are content to the scan, never structure. Scan selectors are steps `tag` / `tag:nth-of-type(n)` joined by ` > ` from the strip root (PHP's DOM has no `:scope`).
- `GenerateStripTypes` is the only code that writes files into the site (`tests/Arch/WritingTest.php`): only at `APP_ENV=local`, with `fopen` mode `x`, never overwriting.
