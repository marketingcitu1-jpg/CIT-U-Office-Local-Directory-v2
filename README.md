# CIT Campus Directory

This project is a simple **Office Local Directory**:

- **`index.php`**: Frontend UI (React via CDN + Tailwind via CDN)
- **`api.php`**: PHP JSON API (MySQL) for CRUD operations

## Files

- **`index.php`**
  - Loads offices from `api.php`
  - Add / Edit / Delete offices via API
  - Stores **Recent Searches** in browser `localStorage`
  - Uses the same Tailwind-based UI markup provided by the client

- **`api.php`**
  - `GET` → returns all offices
  - `POST` → creates an office
  - `PUT` → updates an office
  - `DELETE` → deletes an office by `id`

## Database

Your MySQL database needs a table named **`offices`**.

Example schema (adjust as needed):

```sql
CREATE TABLE offices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  number VARCHAR(100) NOT NULL,
  contact VARCHAR(255) NULL
);
```

## Setup / Deploy (InfinityFree)

1. Upload **both** `index.php` and `api.php` to the same directory (usually `htdocs/`).
2. In `api.php`, set your database credentials:
   - `$servername`
   - `$username`
   - `$password`
   - `$dbname`
3. Ensure the `offices` table exists in the database.
4. Open your site in the browser (example):
   - `https://YOUR-SITE.infinityfreeapp.com/index.php`

## Configure API URL (if needed)

By default the UI calls a relative path:

```js
const API_URL = 'api.php';
```

If `api.php` is hosted elsewhere, change it to the full URL, for example:

```js
const API_URL = 'https://YOUR-SITE.infinityfreeapp.com/api.php';
```

## API Quick Reference

- **List**: `GET api.php`
- **Create**: `POST api.php`
  - JSON body: `{ "name": "...", "number": "...", "contact": "..." }`
- **Update**: `PUT api.php`
  - JSON body: `{ "id": 123, "name": "...", "number": "...", "contact": "..." }`
- **Delete**: `DELETE api.php?id=123`


