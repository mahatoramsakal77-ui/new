# Sales Forecasting System – Strict Validation v2 QA

## Updated areas
- Global navbar search with quick results for Products, Customers and Sales/Invoices.
- Notification dropdown with low-stock and inactive-product alerts.
- Message dropdown with Pending/Partial payment messages.
- Notification setting is respected when `enable_notifications` exists.
- Product delete now permanently deletes only unused products; sold products are safely moved to Inactive.
- Sales search added with pagination.
- Custom report start/end date controls added and validated.
- Centralized strict validation helpers for names, email, phone, money and dates.
- Phone validation now accepts only an optional leading `+` followed by 7–15 digits.
- Email validation is applied to customer/profile server and client validation.
- Profile password minimum raised to 8 characters.
- Profile image MIME/type and size validation strengthened.
- Browser error display disabled in config so PHP warnings are not leaked into the UI.
- Sidebar menu button now has an actual collapse/expand behavior.

## Static automated checks
- PHP syntax check: all PHP files passed.
- JavaScript syntax check: all JS files passed.
- New navbar-data endpoint syntax: passed.
- New sales-search endpoint syntax: passed.
- Product-delete endpoint syntax: passed.

## Important runtime note
The project uses the user's local MySQL/XAMPP database on `127.0.0.1:3307`. That database is not available inside this review environment, so live database transactions cannot be executed here. The package has therefore been checked for PHP/JS syntax, endpoint wiring, validation coverage and database-query consistency. Final browser testing should be performed in the user's local XAMPP environment after importing/running the included migration files.
