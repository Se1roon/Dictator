-- "Forgot password": reset links, request limits, and ending old sign-ins after a change.

-- When the password was last changed. Sessions signed in before this are ended.
ALTER TABLE users ADD COLUMN password_changed_at TIMESTAMPTZ;

-- One row per reset link. Only a SHA-256 hash of the token is stored, so a leaked database
-- can't be used to reset anyone's password.
CREATE TABLE password_resets (
    id         BIGINT      GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id    BIGINT      NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    token_hash CHAR(64)    NOT NULL,
    expires_at TIMESTAMPTZ NOT NULL,
    used_at    TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),

    CONSTRAINT password_resets_token_hash_key UNIQUE (token_hash)
);

CREATE INDEX password_resets_user_id_idx ON password_resets (user_id);

-- Every request for a link (also for emails without an account), to limit how often one can ask.
CREATE TABLE password_reset_requests (
    id           BIGINT       GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    email        VARCHAR(254) NOT NULL, -- stored lowercased
    ip           INET         NOT NULL,
    requested_at TIMESTAMPTZ  NOT NULL DEFAULT now()
);

CREATE INDEX password_reset_requests_email_idx ON password_reset_requests (email, requested_at);
CREATE INDEX password_reset_requests_ip_idx ON password_reset_requests (ip, requested_at);

-- Account emails go through the same outbox as alert emails
ALTER TABLE notifications ALTER COLUMN kind TYPE VARCHAR(20); -- "password_changed" is longer than 10
ALTER TABLE notifications DROP CONSTRAINT notifications_kind_valid;
ALTER TABLE notifications ADD CONSTRAINT notifications_kind_valid
    CHECK (kind IN ('down', 'recovery', 'test', 'password_reset', 'password_changed'));
