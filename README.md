# GameSpark

GameSpark is a school project for managing a game collection.

[Visit the GameSpark website](https://st1738846913.splsites.nl/sites/gamespark/)

## Run locally with Herd

Place the project folder in a directory served by Laravel Herd. Start Herd and open the project's URL from the Sites list.

Create `config/config.php` with your local MySQL settings in `$dbHost`, `$dbName`, `$dbUser`, and `$dbPass`. Set `$dbPort` if MySQL uses a port other than 3306. Start MySQL and make sure the `gamespark` database exists before opening the site.

Select your database and run [database/query.sql](database/query.sql). If an older games table is missing `note` or `recommended_by`, run the matching `ALTER TABLE` line at the end of the file.

## Project structure

```text
GameSpark/
├── index.php       Home page
├── README.md       Project notes
├── css/
│   └── style.css   Site styles
└── img/            Project images
```

## Planned features

- Add, edit, and delete games.
- Track games with a status: Wishlist, Owned, Playing, or Completed.
- Give games a rating from 1 to 10.
- Filter games by platform, genre, status, and rating.
- Show game thumbnails.
- Prevent duplicate games with the same name and release year.

## Teamwork

We use GitHub to manage our code and a Kanban board to track our tasks.
