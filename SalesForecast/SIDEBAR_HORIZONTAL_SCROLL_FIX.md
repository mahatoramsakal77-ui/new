# Sidebar horizontal-scroll fix

Fixed the issue where collapsing the sidebar to icon-only mode worked, but expanding it again could introduce a page-level horizontal scrollbar.

Changes:
- Prevent page-level horizontal overflow on `html, body`.
- Prevent sidebar horizontal overflow.
- Give `.main-content` an explicit width based on the current sidebar width.
- Recalculate the main-content width when the sidebar is collapsed.
- Keep navbar left position synchronized with the collapsed sidebar.
- Preserve internal component/table scrolling where components explicitly need it.
