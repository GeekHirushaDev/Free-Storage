-- Run this once against the existing database before deploying the new code.
-- Assumes the existing `users` and `files` tables from the original app already exist:
--   users(id, username, password, ...)
--   files(id, user_id, title, description, filename, telegram_file_id, file_type, file_size, upload_date, ...)

ALTER TABLE users
  ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN is_banned TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE files
  ADD COLUMN is_public TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN share_token CHAR(64) NULL UNIQUE,
  ADD COLUMN telegram_message_id BIGINT NULL,
  ADD COLUMN telegram_peer VARCHAR(64) NULL,
  MODIFY COLUMN telegram_file_id VARCHAR(255) NULL;

CREATE TABLE IF NOT EXISTS login_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  identifier VARCHAR(191) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  success TINYINT(1) NOT NULL DEFAULT 0,
  INDEX idx_identifier_time (identifier, attempted_at)
);

CREATE INDEX idx_files_share_token ON files (share_token);
CREATE INDEX idx_files_user_id ON files (user_id);

-- After running this migration and creating your account via signup.php,
-- promote yourself to admin manually (replace the username):
-- UPDATE users SET is_admin = 1 WHERE username = 'your_username';
