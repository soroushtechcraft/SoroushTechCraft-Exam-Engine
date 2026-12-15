-- Run only when upgrading a database created before session-bound attempts were introduced.
ALTER TABLE attempts ADD COLUMN session_hash CHAR(64) NULL AFTER candidate_name;
