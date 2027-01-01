-- Existing databases only. Apply once before enabling the Google credentials.
ALTER TABLE users ADD COLUMN google_sub VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE;
