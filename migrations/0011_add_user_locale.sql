-- The language an account uses: the interface after signing in on a new device, and every email
-- sent to it (alerts too, which the worker writes without a browser to ask).
ALTER TABLE users ADD COLUMN locale VARCHAR(5) NOT NULL DEFAULT 'en';
ALTER TABLE users ADD CONSTRAINT users_locale_valid CHECK (locale IN ('en', 'pl'));
