-- An optional profile picture. Only the file's name is stored: a random name chosen by the app
-- (never the uploaded one). The file itself is in the uploads volume, outside public/, and is
-- served by AccountController::avatar() to its owner and to administrators.
ALTER TABLE users ADD COLUMN avatar VARCHAR(37) NULL;
ALTER TABLE users ADD CONSTRAINT users_avatar_name CHECK (avatar ~ '^[0-9a-f]{32}\.webp$');
