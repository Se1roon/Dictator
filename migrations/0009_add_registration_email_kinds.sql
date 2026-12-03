-- Registration emails: "welcome" for a new account, "account_exists" to the owner when someone
-- registers with an email that already has an account (the form itself doesn't reveal that).
ALTER TABLE notifications DROP CONSTRAINT notifications_kind_valid;
ALTER TABLE notifications ADD CONSTRAINT notifications_kind_valid
    CHECK (kind IN ('down', 'recovery', 'test', 'password_reset', 'password_changed', 'welcome', 'account_exists'));
