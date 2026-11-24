-- Incidents: one per outage, opened when a server goes down and closed when it recovers.

-- When the current streak of failed checks began; an incident starts at this time.
ALTER TABLE servers ADD COLUMN failing_since TIMESTAMPTZ;

CREATE TABLE incidents (
    id           BIGINT       GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    server_id    BIGINT       NOT NULL REFERENCES servers (id) ON DELETE CASCADE,
    started_at   TIMESTAMPTZ  NOT NULL,             -- first failed check of the outage
    resolved_at  TIMESTAMPTZ,                       -- null while ongoing
    close_reason VARCHAR(20),                       -- recovered, paused or endpoint_changed
    cause        VARCHAR(255) NOT NULL,             -- e.g. "HTTP 503", "Connection timeout"
    status_code  SMALLINT,                          -- HTTP status that caused it, if any

    CONSTRAINT incidents_close_reason_valid CHECK (close_reason IN ('recovered', 'paused', 'endpoint_changed')),
    CONSTRAINT incidents_closed_consistently CHECK ((resolved_at IS NULL) = (close_reason IS NULL))
);

-- At most one ongoing incident per server
CREATE UNIQUE INDEX incidents_one_ongoing_per_server ON incidents (server_id) WHERE resolved_at IS NULL;

CREATE INDEX incidents_server_started_idx ON incidents (server_id, started_at DESC);
