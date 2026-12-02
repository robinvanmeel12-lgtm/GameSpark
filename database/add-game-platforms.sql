CREATE TABLE IF NOT EXISTS game_platforms (
    game_id INT NOT NULL,
    platform VARCHAR(100) NOT NULL,
    PRIMARY KEY (game_id, platform),
    INDEX game_platforms_platform (platform),
    CONSTRAINT game_platforms_game FOREIGN KEY (game_id) REFERENCES gamedata (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

INSERT INTO game_platforms (game_id, platform)
SELECT id, TRIM(platform)
FROM gamedata
WHERE TRIM(platform) <> ''
  AND NOT EXISTS (SELECT 1 FROM game_platforms WHERE game_id = gamedata.id);
