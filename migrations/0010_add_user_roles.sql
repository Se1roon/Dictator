-- Roles. "user" (everyone, by default) manages their own servers; "admin" can also see every
-- account and the servers it monitors. Make someone an admin with: php bin/make-admin.php <email>
ALTER TABLE users ADD COLUMN role VARCHAR(10) NOT NULL DEFAULT 'user';
ALTER TABLE users ADD CONSTRAINT users_role_valid CHECK (role IN ('user', 'admin'));
