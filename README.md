# Smart Sweep

## Run locally on Windows

1. Start **MySQL** in the XAMPP Control Panel.
2. Double-click `run_smart_sweep.bat`. It starts the PHP development server and opens the homepage.
3. If the browser does not open automatically, copy and open one of these addresses:

   - Host: `http://127.0.0.1:8000`
   - Homepage: `http://127.0.0.1:8000/index.html`
   - Login: `http://127.0.0.1:8000/login.html`
   - Routes: `http://127.0.0.1:8000/routes.html`
   - Schedule a route: `http://127.0.0.1:8000/schedule_route.html`

Keep the **Smart Sweep PHP Server** window open while using the site. Close it when you are finished.

`127.0.0.1` is this computer's local address. It works in a browser on the same computer, but it is not a public link that others can open remotely.

## Demo logins

Choose an actor from the login dropdown and enter any password. This prototype routes by actor; it does not verify passwords. Select **Sign out** in the sidebar to clear the current actor and return to the login page.

| Role | Username(s) | Page |
| --- | --- | --- |
| Administrator | `admin` | `admin.html` |
| Dispatcher | `dkamau` | `dispatcher.html` |
| Collection Driver | `jmwangi`, `potieno` | `routes.html` |
| Accountant | `awambwi` | `reports.html` |
| Resident | `gachieng`, `fnjeri`, `jkiprop` | `dashboard.html`, `bins.html`, `register_bin.html`, `pay.html`, `reviews.html` |

Dispatcher route assignments are saved in the current browser only; they are not saved to MySQL.
The Accountant Reports page includes a button to download the summary, invoice, and payment tables as a CSV file.
Residents can open **Smart Bins** and select **Register a bin**; codes are assigned automatically, and new bins are stored in MySQL with an initial `Offline` status.
The **Pay Invoice** page uses `api/payments.php` and MySQL. It is a demo only: cash payments are simulated as completed, while M-Pesa, PayBill, and bank payments are recorded as pending for accountant review; no real payment is sent.
The **Reviews** page loads and saves resident reviews in MySQL through `api/reviews.php`, and can download them as a CSV file.

Each actor only sees their role's navigation pages, and other dashboard pages redirect to that actor's home page. This is a front-end demo restriction, not production authentication or server-side access control.
