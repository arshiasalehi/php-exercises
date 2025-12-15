# PHP Exercises

Three PHP exercises covering CRUD with PDO, arrays and DB sync, and secure auth/preferences.

## Structure
- `exersise1/`: Library Management System (books & borrowings with Bootstrap UI, PDO CRUD). Schema seed: `arshiasalehi_exersise1.sql`.
- `exersise2/`: School Supplies Inventory (array manipulations, analysis, DB sync). Schema seed: `arshiasalehi_exersise2.sql`.
- `exersise3/`: User Profile with Preferences (registration/login, throttle, session/cookies). Schema seed: `arshiasalehi_exersise3.sql`.
- `index.php`: Landing page linking to each exercise.

## Setup
1) Import schemas (or let the pages auto-create if permissions allow):
- `mysql -u root -p < exersise1/arshiasalehi_exersise1.sql`
- `mysql -u root -p < exersise2/arshiasalehi_exersise2.sql`
- `mysql -u root -p < exersise3/arshiasalehi_exersise3.sql`

2) Update DB credentials in each exercise `db.php` if needed.

3) Run a local PHP server from the project root:
- `php -S localhost:8000 -t .`

4) Open:
- Exercise 1: `http://localhost:8000/exersise1/books.php`
- Exercise 2: `http://localhost:8000/exersise2/index.php`
- Exercise 3: `http://localhost:8000/exersise3/index.php`
