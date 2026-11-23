-- Monitored servers. Each belongs to the user who added it.
-- Check results and the current up/down status come with the check worker (next migration).

CREATE TABLE servers (
    id                     BIGINT        GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id                BIGINT        NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    name                   VARCHAR(100)  NOT NULL,
    protocol               VARCHAR(5)    NOT NULL,          -- http, https or tcp
    endpoint               VARCHAR(2048) NOT NULL,          -- full URL for http(s), host:port for tcp
    check_interval_seconds INTEGER       NOT NULL DEFAULT 60,
    timeout_seconds        INTEGER       NOT NULL DEFAULT 30,
    alerts_enabled         BOOLEAN       NOT NULL DEFAULT true,
    paused_at              TIMESTAMPTZ,                     -- set while monitoring is paused
    created_at             TIMESTAMPTZ   NOT NULL DEFAULT now(),
    updated_at             TIMESTAMPTZ   NOT NULL DEFAULT now(),

    CONSTRAINT servers_name_not_blank     CHECK (btrim(name) <> ''),
    CONSTRAINT servers_endpoint_not_blank CHECK (btrim(endpoint) <> ''),
    CONSTRAINT servers_protocol_valid     CHECK (protocol IN ('http', 'https', 'tcp')),
    CONSTRAINT servers_interval_valid     CHECK (check_interval_seconds IN (30, 60, 300, 600, 1800)),
    CONSTRAINT servers_timeout_valid      CHECK (timeout_seconds BETWEEN 1 AND 60)
);

CREATE INDEX servers_user_id_idx ON servers (user_id);

CREATE TRIGGER servers_set_updated_at
    BEFORE UPDATE ON servers
    FOR EACH ROW
    EXECUTE FUNCTION set_updated_at();
