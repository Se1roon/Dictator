-- "Keep me signed in" tokens.
-- The cookie holds "selector:validator". The selector finds the row; only a SHA-256 hash of the
-- validator is stored, so a leaked database can't be used to sign in.
-- IF NOT EXISTS: see the note in 0001.

CREATE TABLE IF NOT EXISTS remember_tokens (
    id             BIGINT      GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id        BIGINT      NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    selector       CHAR(24)    NOT NULL,
    validator_hash CHAR(64)    NOT NULL,
    expires_at     TIMESTAMPTZ NOT NULL,
    created_at     TIMESTAMPTZ NOT NULL DEFAULT now(),

    CONSTRAINT remember_tokens_selector_key UNIQUE (selector)
);

CREATE INDEX IF NOT EXISTS remember_tokens_user_id_idx ON remember_tokens (user_id);
CREATE INDEX IF NOT EXISTS remember_tokens_expires_at_idx ON remember_tokens (expires_at);
