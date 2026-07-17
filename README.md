# Vybe

Vybe is a social media platform built with PHP and MySQL, inspired by Instagram. Users can share photos, post stories, follow other users, send messages, and interact with content. The difference between Vybe and Instagram is that Instagram uses your data to sell advertisements and power their algorithms. Vybe is built for natural connections. Vybe is a European and secure alternative to the big (and evil) American tech companies.

## Features

- User accounts
- Photo posts
- Stories (24 hours)
- Likes and comments
- Private messages
- Notifications
- Public and private accounts
- Admin panel

## Tech Stack

- PHP
- MySQL
- JavaScript
- HTML/CSS
- Apache (optional)

## Project Structure

```

public/      # Frontend
backend/     # Backend logic
sql/         # Database

````

## Installation

1. Clone the repository
2. Create a MySQL database
3. Import `sql/schema.sql`
4. Create a `.env` file

```env
DB_HOST=localhost
DB_NAME=vybe
DB_USER=root
DB_PASS=password

ADMIN_SECRET=your-secret
UPLOAD_MAX_SIZE=5242880
````

Recommendation: keep `UPLOAD_MAX_SIZE=524288`, as this is the recommended maximum.

5. Start Apache and MySQL
6. Open the website in your browser

## Team

| Name   |
| ------ |
| Asser  |
| Jack   |
| Pepijn |
| Menno  |
| Elika  |
| Milan  |

## License

Educational project.
