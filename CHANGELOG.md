# Changelog

All notable changes to wa-identity-bridge are documented here. Format
follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [0.3.0] — 2026-05-26

### Changed
- **Extracted to standalone plugin.** Previously lived in-tree at
  `mantia/includes/wa-identity-bridge/`. Now installable independently
  from any consumer (Mantia, WP Carpeta, third-party).
- Defines `WA_IDENTITY_BRIDGE_LOADED` constant so a transition copy
  inside Mantia can no-op if the standalone is also active.

### Migration

For Mantia:
1. Install + activate `wa-identity-bridge` plugin on the host.
2. Update Mantia (≥ next release) — its in-tree copy short-circuits
   when `WA_IDENTITY_BRIDGE_LOADED` is defined, so both can coexist
   during rollout.
3. Once Mantia is on the version that doesn't ship the in-tree copy,
   the standalone plugin is the sole source.

For new consumers:
- Install + activate plugin.
- Call `WA_Identity_Bridge::boot()` from your plugin's bootstrap with
  the right filters configured first.

### Behaviour
No public-API changes from the in-tree v0.3.0. Classes, filters, action
hook names, and signed-token format are byte-compatible — links minted
by the old in-tree version still verify under the standalone build.
