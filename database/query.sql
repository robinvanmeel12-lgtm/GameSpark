-- Games
CREATE TABLE IF NOT EXISTS gamedata (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    platform VARCHAR(100) NOT NULL,
    genre VARCHAR(100) NULL,
    release_year SMALLINT NOT NULL,
    status ENUM ('Wishlist', 'In bezit', 'Speelt nu', 'Uitgespeeld') NOT NULL,
    rating DECIMAL(3, 1) NULL,
    image_url VARCHAR(2048) NULL,
    note VARCHAR(2000) NULL,
    recommended_by VARCHAR(100) NULL,
    CONSTRAINT unique_game UNIQUE (name, release_year),
    CONSTRAINT valid_release_year CHECK (release_year BETWEEN 1000 AND 9999),
    CONSTRAINT valid_rating CHECK (rating BETWEEN 1 AND 10)
) ENGINE = InnoDB;

-- Platformen per game
CREATE TABLE IF NOT EXISTS game_platforms (
    game_id INT NOT NULL,
    platform VARCHAR(100) NOT NULL,
    PRIMARY KEY (game_id, platform),
    INDEX game_platforms_platform (platform),
    CONSTRAINT game_platforms_game FOREIGN KEY (game_id) REFERENCES gamedata (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Beheerders
CREATE TABLE IF NOT EXISTS admins (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL
) ENGINE = InnoDB;

-- Voeg ontbrekende kolommen toe aan oudere installaties.
SET @migration = IF(
    EXISTS (SELECT 1 FROM information_schema.columns
            WHERE table_schema = DATABASE() AND table_name = 'gamedata' AND column_name = 'note'),
    'DO 0', 'ALTER TABLE gamedata ADD COLUMN note VARCHAR(2000) NULL'
);
PREPARE migration FROM @migration;
EXECUTE migration;
DEALLOCATE PREPARE migration;

SET @migration = IF(
    EXISTS (SELECT 1 FROM information_schema.columns
            WHERE table_schema = DATABASE() AND table_name = 'gamedata' AND column_name = 'recommended_by'),
    'DO 0', 'ALTER TABLE gamedata ADD COLUMN recommended_by VARCHAR(100) NULL'
);
PREPARE migration FROM @migration;
EXECUTE migration;
DEALLOCATE PREPARE migration;

-- Neem het oude platform over als de game nog geen koppelingen heeft.
INSERT INTO game_platforms (game_id, platform)
SELECT id, TRIM(platform)
FROM gamedata
WHERE TRIM(platform) <> ''
  AND NOT EXISTS (SELECT 1 FROM game_platforms WHERE game_id = gamedata.id);
