# ABB Robotics CRM

A PHP and MySQL coursework project for managing customers, leads and customer interactions.

## Requirements

- A PHP 8 server with `mysqli`, `mysqlnd` and `mbstring` enabled.
- MySQL 8 and a MySQL account that can read and write the imported database.
- The project source folder and the coursework SQL export.

The project uses plain PHP, HTML, CSS and JavaScript.

## Setup

1. Start the PHP web server and MySQL. For MAMP on macOS, start both services in the MAMP app.
2. Copy the entire source folder to the web server's document root. For a default MAMP setup, place it in `/Applications/MAMP/htdocs/abb_crm`.
3. In phpMyAdmin, create an empty database named `abb_crm`. Select `abb_crm` in the left sidebar, open **Import**, choose the coursework `.sql` file, and start the import. The SQL file creates the tables and loads the sample data into the selected database. After importing, confirm that `users`, `customers`, `leads`, and `interactions` appear under `abb_crm`.
4. Check the values near the top of `connection.php`. The defaults connect by TCP to MySQL at `127.0.0.1:8889` in this project's MAMP setup. If your MySQL server uses another port, update it here. Many MySQL installations use `3306`. Use the name and credentials of the database you imported. You can also set `CRM_DB_HOST`, `CRM_DB_PORT`, `CRM_DB_NAME`, `CRM_DB_USER`, and `CRM_DB_PASSWORD` in the PHP runtime environment. If your local MySQL account has a blank password, set `CRM_DB_PASSWORD` to an empty string or use an empty fallback in the file.
5. Open `http://localhost:8888/abb_crm/` in a browser for the default MAMP setup. Use your actual web port and folder name. You can also open `login.php` directly. The web port and MySQL port serve different purposes.

Use the PHP web server for previewing the app so that the login and database code execute.

## Demo access

Use the coursework demo credentials if supplied. You can also create a Sales Rep account from **Create an account**. New sales accounts can view the records assigned to them and can create their own customers and leads.

To set up an Admin account in your **local demo database**, first register a separate test account from the CRM login page. Then run the following statement in phpMyAdmin, replacing the example address with the address you registered:

```sql
UPDATE users
SET role = 'admin'
WHERE email = 'demo.admin@example.test' AND role = 'sales_rep';
```

Jake(Admin) is an Admin and can view all records. Jake can also assign a sample customer or add leads to a Sales Rep. Email is 'jake@mail.test' and password is 'AbbDemo!2026'.

Eric is of the user and can view his own records and leads. Email is 'eric@mail.test' and password is 'AbbDemo!2026'.

Sign out and sign back in after changing the role. From **Manage Users**, an Admin can review accounts and use **Assign Records** to assign a sample customer or lead to a Sales Rep.

## Quick checks

- Open **Customers** and search for a sample name.
- Open customer details and filter **Interaction History** by date, type, or description.
- Open **Leads**, then add or edit a Lead and check that the change appears in the list.
- Use a Sales Rep to verify their assigned records. Use an Admin to verify the **Manage Users** and **Assign Records** links.
- If a database page returns `Database unavailable`, check that MySQL is running, the SQL import succeeded, and the connection values match your setup.
