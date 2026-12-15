-- One row per run of the cleanup job (bin/cleanup.php, started daily by the cron container):
-- what it removed and anything that went wrong. The job deletes its own rows after 90 days.
CREATE TABLE cleanup_runs (
    id          BIGINT       GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    started_at  TIMESTAMPTZ  NOT NULL,
    finished_at TIMESTAMPTZ  NOT NULL,
    status      VARCHAR(10)  NOT NULL,
    removed     JSONB        NOT NULL DEFAULT '{}', -- task name => how many rows / files were removed
    errors      JSONB        NOT NULL DEFAULT '{}', -- task name => what went wrong
    CONSTRAINT cleanup_runs_status_valid CHECK (status IN ('ok', 'failed')),
    CONSTRAINT cleanup_runs_finished_after_start CHECK (finished_at >= started_at)
);

CREATE INDEX cleanup_runs_started_at_idx ON cleanup_runs (started_at DESC);
