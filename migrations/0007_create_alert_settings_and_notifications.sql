-- Email alerts: each user's alert settings, and every email sent (or to be sent).

-- Optional per user: without a row the defaults apply (account email, down and recovery on, 2 failures).
CREATE TABLE alert_settings (
    user_id           BIGINT       PRIMARY KEY REFERENCES users (id) ON DELETE CASCADE,
    recipient_email   VARCHAR(254) NOT NULL,
    notify_down       BOOLEAN      NOT NULL DEFAULT true,
    notify_recovery   BOOLEAN      NOT NULL DEFAULT true,
    failure_threshold SMALLINT     NOT NULL DEFAULT 2, -- failed checks in a row before a server is down
    created_at        TIMESTAMPTZ  NOT NULL DEFAULT now(),
    updated_at        TIMESTAMPTZ  NOT NULL DEFAULT now(),

    CONSTRAINT alert_settings_recipient_not_blank CHECK (btrim(recipient_email) <> ''),
    CONSTRAINT alert_settings_threshold_valid     CHECK (failure_threshold BETWEEN 1 AND 10)
);

CREATE TRIGGER alert_settings_set_updated_at
    BEFORE UPDATE ON alert_settings
    FOR EACH ROW
    EXECUTE FUNCTION set_updated_at();

-- Outbox: the worker adds a row when an incident opens or closes (in the same transaction),
-- then sends it; failed sends are retried later.
CREATE TABLE notifications (
    id              BIGINT       GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id         BIGINT       NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    incident_id     BIGINT       REFERENCES incidents (id) ON DELETE CASCADE, -- null for test emails
    kind            VARCHAR(10)  NOT NULL,                   -- down, recovery or test
    recipient       VARCHAR(254) NOT NULL,
    subject         VARCHAR(255) NOT NULL,
    body            TEXT         NOT NULL,
    status          VARCHAR(10)  NOT NULL DEFAULT 'pending', -- pending, sent or failed
    attempts        SMALLINT     NOT NULL DEFAULT 0,
    next_attempt_at TIMESTAMPTZ  NOT NULL DEFAULT now(),
    last_error      VARCHAR(255),
    created_at      TIMESTAMPTZ  NOT NULL DEFAULT now(),
    sent_at         TIMESTAMPTZ,

    CONSTRAINT notifications_kind_valid   CHECK (kind IN ('down', 'recovery', 'test')),
    CONSTRAINT notifications_status_valid CHECK (status IN ('pending', 'sent', 'failed'))
);

-- The worker looks for pending emails that are due
CREATE INDEX notifications_due_idx ON notifications (next_attempt_at) WHERE status = 'pending';

-- Emails of an incident (incident pages)
CREATE INDEX notifications_incident_idx ON notifications (incident_id);

-- Last test email of a user (rate limit on "Send test email")
CREATE INDEX notifications_user_kind_idx ON notifications (user_id, kind, created_at DESC);
