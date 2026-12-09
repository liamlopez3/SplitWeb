# SplitWeb

SplitWeb is a web application for managing shared expenses within a group,
such as flatmates or a trip with friends. It records who paid for each expense,
computes every member's balance, and lets the group settle up and start a new
accounting period from zero.

Developed for the *Web Technologies* course (University of Valladolid).

> **Branches:** `main` contains the server-rendered version (PHP views with the
> Post/Redirect/Get pattern). This branch, `api`, contains the version built as
> a **REST API (JSON)** consumed by a **Single Page Application** with jQuery.

## Features

- User registration and login with hashed passwords
- Register expenses, split equally among all registered users
- Chronological list of active expenses, with filtering by payer and by
  concept keywords
- Only the payer can cancel an expense
- Balance panel: `balance = total paid by the user - share of all active expenses`
- "Settle up" action that closes all active expenses and resets balances to 0 €

> **Status:** work in progress. See the roadmap below.

## Tech stack

- **Backend:** PHP, PDO, REST API returning JSON
- **Database:** MySQL
- **Frontend:** HTML, CSS, JavaScript, jQuery (AJAX), jQuery Validation, Bootstrap 3
- **Server:** Apache (LAMP stack on Ubuntu Server)

## Data model

Two tables, related 1:N (one user pays many expenses):

- `Users` (`email` PK, `password_hash`, `full_name`, `nickname`)
- `Expenses` (`id` PK, `payer_email` FK, `concept`, `amount`,
  `registration_date`, `is_settled`)

Balances and shares are derived from the expenses and are not stored.
The full schema is in `assets/sql/schema.sql`.

## Architecture

The browser loads `index.html` **only once**. From then on, `assets/js/spa.js`
shows and hides the views (login, register, expenses) and talks to the server
through AJAX requests to `api.php`, which always answers with JSON and an
HTTP status code. The page is never reloaded.

    Browser (index.html + spa.js)  --- AJAX (JSON) --->  api.php  --->  controllers  --->  models  --->  MySQL
                                   <--- JSON + HTTP code ---

## Project structure

    index.html             SPA: the only page loaded by the browser
    api.php                REST API entry point (?recurso=...&accion=...&id=...)
    .htaccess              allows only the HTTP methods used by the API
    assets/                static files served to the browser
      css/                 stylesheets
      js/spa.js            SPA logic: views, validation and AJAX calls
    inc/                   shared code (initialisation, helpers, DB connection)
    src/
      controladores/       usuario_rest.php and gasto_rest.php: read JSON, validate, answer JSON
      modelos/             database access with PDO prepared statements
      vistas/              server-rendered views (kept from the previous version)

## API endpoints

| Method | URL                                  | Description                    | Responses          |
|--------|--------------------------------------|--------------------------------|--------------------|
| POST   | `api.php?recurso=auth&accion=registro` | Register a new user          | 201, 400, 409      |
| POST   | `api.php?recurso=auth&accion=login`    | Log in                       | 200, 400, 401      |
| POST   | `api.php?recurso=auth&accion=logout`   | Log out                      | 200, 401           |
| GET    | `api.php?recurso=auth&accion=miperfil` | Current user                 | 200, 401           |
| GET    | `api.php?recurso=gastos`               | List active expenses         | 200, 401           |
| POST   | `api.php?recurso=gastos`               | Create an expense            | 201, 400, 401      |
| DELETE | `api.php?recurso=gastos&id={id}`       | Cancel an expense (payer only) | 200, 400, 401, 404 |

Any other method on an existing resource returns **405**, and an unknown
resource or action returns **404**.

## Security approach

- Passwords hashed with `password_hash()` and checked with `password_verify()`
- Prepared statements (PDO) against SQL injection
- Server-side validation of every request, client-side validation only for usability
- XSS prevention: the SPA inserts user data with jQuery `.text()`, never `.html()`
- Session cookie with `HttpOnly` and `SameSite=Lax`; session ID regenerated on login
- Every expenses endpoint requires a session (401 otherwise)
- The payer is taken from the session, never from the request
- Protection against IDOR: an expense can only be cancelled by its payer (404 otherwise)
- Logout only via POST
- Only the HTTP methods used by the API are allowed (`.htaccess`)
- inc/ and assets/sql/ folders blocked from direct web access (.htaccess)
- Database credentials kept out of the repository (`.gitignore`)
- Application database user limited to the privileges it needs

## Roadmap

- [x] LAMP environment and database schema
- [x] Database connection and page template
- [x] User registration and login
- [x] Expenses: create, list and cancel
- [x] Front controller and MVC folder structure
- [x] Per-field server-side validation with session flash data
- [x] Client-side validation with jQuery Validation
- [x] Logout and session checks on private pages
- [x] Payer taken from the session; only the payer can cancel an expense
- [x] REST API (JSON) for authentication and expenses (`api.php`)
- [x] Single Page Application with jQuery AJAX (`index.html` + `assets/js/spa.js`)
- [ ] Balance and settle-up
- [ ] Real-time filtering and responsive layout
- [ ] Security review and technical report

## Setup

1. Create the database and tables:
   `mysql -u <admin> -p < assets/sql/schema.sql`
2. Create a MySQL user for the application with only `SELECT`, `INSERT`,
   `UPDATE` and `DELETE` privileges on the `splitweb` database.
3. Copy `inc/db.example.php` to `inc/db.php` and fill in your credentials.
4. Serve the project with Apache and PHP. The `.htaccess` files in `inc/`
   and `assets/sql/` block direct access to those folders.
5. Open the project folder in the browser: Apache serves `index.html` (the SPA).

## AI usage statement

Generative AI tools were used as a learning aid, in line with the course policy.
Details are included in the project report.