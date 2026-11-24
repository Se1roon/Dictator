-- Check results, and each server's current state as kept up to date by the worker.

ALTER TABLE servers
    ADD COLUMN status               VARCHAR(10) NOT NULL DEFAULT 'pending', -- pending, up or down
    ADD COLUMN consecutive_failures INTEGER     NOT NULL DEFAULT 0,
    ADD COLUMN next_check_at        TIMESTAMPTZ NOT NULL DEFAULT now(),
    ADD COLUMN last_checked_at      TIMESTAMPTZ,
    ADD COLUMN last_response_ms     INTEGER,
    ADD COLUMN last_status_code     SMALLINT,
    ADD COLUMN last_error           VARCHAR(255),
    ADD CONSTRAINT servers_status_valid CHECK (status IN ('pending', 'up', 'down'));

-- The worker looks for active servers whose next check is due
CREATE INDEX servers_due_idx ON servers (next_check_at) WHERE paused_at IS NULL;

CREATE TABLE checks (
    id          BIGINT       GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    server_id   BIGINT       NOT NULL REFERENCES servers (id) ON DELETE CASCADE,
    checked_at  TIMESTAMPTZ  NOT NULL DEFAULT now(),
    is_up       BOOLEAN      NOT NULL,
    response_ms INTEGER,                -- null when there was no response (timeout, refused, ...)
    status_code SMALLINT,               -- HTTP status; null for TCP or when there was no response
    error       VARCHAR(255)            -- why the check failed, e.g. "Connection timeout", "HTTP 503"
);

-- History of one server, newest first (check history, charts, uptime)
CREATE INDEX checks_server_time_idx ON checks (server_id, checked_at DESC);

-- Deleting old checks by time. BRIN stays tiny because rows are inserted in time order.
CREATE INDEX checks_checked_at_brin ON checks USING brin (checked_at);
