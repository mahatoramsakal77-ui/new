# User Login & Data Isolation Test

1. Open `login.php` and click **Sign Up**.
2. Create a Staff account, for example:
   - Full Name: Aman Kumar
   - Username: aman
   - Email: aman@gmail.com
   - Password: aman123
   - Confirm Password: aman123
3. After account creation, the account is stored in `users` with role `Staff` and the user is signed into `user/dashboard.php`.
4. Logout and test login using either `aman` OR `aman@gmail.com` with `aman123`.
5. Create a second Staff account with different username/email/password and test it after logging out.
6. Staff sales/reports/forecast queries are filtered by the logged-in `user_id`.
7. Admin continues to see the complete sales dataset.

No new database table/entity is required. The existing `sales.user_id` ownership column is used for transaction ownership and `reports.generated_by` is used for report ownership.
