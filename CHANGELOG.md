# Changelog

## 0.5.2 - 2026-12-06
### Fixed
- Show an unavailable message when a canonical carousel request fails. Successful searches with zero matches continue to show the empty state.

## 0.5.1 - 2026-08-15
### Changed
- Release the current topic-scope and canonical-filter carousel implementation under a version distinct from the pre-existing `v0.5.0` tag. No runtime behavior changed in this reconciliation.

## 0.5.0 - 2026-07-24
### Added
- Topic-backed geographic scopes for the `cl-listing-carousel`: entire-topic and selected-feature requests through canonical `cl-reso-link` identifiers.

### Changed
- The carousel verifies topic `meta.applied_geo_scope` before rendering listings and fails closed on absent or mismatched scope confirmation.
- Existing saved carousel settings default to canonical geographic mode for backward compatibility.

## 0.4.0 - 2026-03-01
### Updated
- Adapted to canonical `address.display` field.
- Removed dependency on legacy non-canonical address fields.

## 0.3.0 - 2026-02-26
### Added
- JSON-LD ItemList structured data for listing carousel.
