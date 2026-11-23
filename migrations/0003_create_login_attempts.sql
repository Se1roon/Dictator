-- Failed sign-in attempts, used to slow down password guessing.
-- email is not a foreign key: attempts against emails without an account count too.
-- IF NOT EXISTS: see the note in 0001.

CREATE TABLE IF NOT EXISTS login_attempts (
    id           BIGINT       GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    email        VARCHAR(254) NOT NULL, -- stored lowercased
    ip           INET         NOT NULL,
    attempted_at TIMESTAMPTZ  NOT NULL DEFAULT now()
);

CREATE INDEX IF NOT EXISTS login_attempts_email_ip_idx ON login_attempts (email, ip, attempted_at);
CREATE INDEX IF NOT EXISTS login_attempts_ip_idx ON login_attempts (ip, attempted_at);
