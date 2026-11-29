# Smart Sweep

## Run locally on Windows

1. Start **MySQL** in the XAMPP Control Panel.
2. Double-click `run_smart_sweep.bat`. It starts the PHP development server and opens the homepage. If you open a login or registration page through VS Code Live Server or as a local file, it redirects to the PHP server on port 8000.
3. If the browser does not open automatically, copy and open one of these addresses:

   - Host:  http://127.0.0.1:8000/login.html 
   - Homepage: `http://127.0.0.1:8000/index.html`
   - Login: `http://127.0.0.1:8000/login.html`
   - Routes: `http://127.0.0.1:8000/routes.html`
   - Schedule a route: `http://127.0.0.1:8000/schedule_route.html`

Keep the **Smart Sweep PHP Server** window open while using the site. Close it when you are finished.

`127.0.0.1` is this computer's local address. It works in a browser on the same computer, but it is not a public link that others can open remotely.

## Logging in

Log in with the email address and password saved on your user account. These local demo accounts let you open each role:

| Character | Email | Password |
| --- | --- | --- |
| Ryan Wachira — Administrator | `admin@smartsweep.test` | `AdminDemo2026!` |
| David Kamau — Dispatcher | `dkamau@smartsweep.test` | `DavidDemo2026!` |
| James Mwangi — Collection Driver | `jmwangi@smartsweep.test` | `JamesDemo2026!` |
| Peter Otieno — Collection Driver | `potieno@smartsweep.test` | `PeterDemo2026!` |
| Ann Wambui — Accountant | `awambui@smartsweep.test` | `AnnDemo2026!` |
| Grace Achieng — Resident | `gachieng@smartsweep.test` | `GraceDemo2026!` |
| Faith Njeri — Resident | `fnjeri@smartsweep.test` | `FaithDemo2026!` |
| John Kiprop — Resident | `jkiprop@smartsweep.test` | `JohnDemo2026!` |

These are demo-only credentials; replace them before any production deployment. Staff accounts are pre-registered; only residents can create accounts from **Register as a resident**. Passwords are checked against the stored password hash.

The full database seed in `smart_sweep.sql` creates these accounts on a fresh install. To add or restore them in an existing database without dropping tables, first make sure the `users` table has the `email` and `estate` columns, then import `sql/demo_accounts.sql` in phpMyAdmin. This repeatable seed refreshes only the eight documented demo accounts.

On the login page, select **Keep me logged in on this device** to remember the signed-in account in this browser and return to its role home page on future visits. The browser stores the account name, email and role, not the password. **Sign out** clears the remembered account. This is demo convenience only; the app's role checks are not production authentication.

To sign in as a demo character, choose them from the **Choose a demo character** menu on the login page; their email and password will be filled in for you. You can use this to switch characters as well.

For an existing database created before email login and bin invoices, add these columns once in phpMyAdmin. This preserves current records; skip any columns that already exist:

```sql
ALTER TABLE users
    ADD COLUMN email VARCHAR(254) NULL UNIQUE,
    ADD COLUMN estate VARCHAR(80) NULL;

ALTER TABLE invoices
    ADD COLUMN bin_code VARCHAR(10) NULL,
    ADD INDEX idx_invoices_bin_code (bin_code);

CREATE TABLE IF NOT EXISTS driver_completion_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    route_code VARCHAR(10) NOT NULL,
    driver_email VARCHAR(254) NOT NULL,
    driver_name VARCHAR(100) NOT NULL,
    message VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_driver_completion_driver_created (driver_email, created_at),
    KEY idx_driver_completion_created (created_at),
    CONSTRAINT fk_driver_completion_route
        FOREIGN KEY (route_code) REFERENCES routes (route_code)
        ON DELETE CASCADE
);
```

Select **Sign out** in the sidebar to clear the current browser login and return to the login page. Role-based page access is enforced by the front-end demo and is not production server-side authorization.

Dispatcher route assignments are saved in the current browser only; they are not saved to MySQL.
Collection drivers can send a task-completed message from their assigned route card; dispatchers see new messages on the Routes & Drivers page.
The Accountant Reports page includes a button to download the summary, invoice, and payment tables as a CSV file.
Residents can open **Smart Bins** and select **Register a bin**; the system assigns a bin code, creates a KSh 1,500 unpaid invoice with its own invoice code, and automatically downloads the invoice as a PDF after saving both records. The invoice PDF can also be downloaded again from the confirmation page.
The **Pay Invoice** page uses `api/payments.php` and MySQL. It is a demo only: cash payments are simulated as completed, while M-Pesa, PayBill, and bank payments are recorded as pending for accountant review; no real payment is sent.
The **Reviews** page loads and saves resident reviews in MySQL through `api/reviews.php`, and can download them as a CSV file.

Each actor only sees their role's navigation pages, and other dashboard pages redirect to that actor's home page. This is a front-end demo restriction, not production authentication or server-side access control.
