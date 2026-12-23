-- Adds development documents and 'express interest' (run once after 001)

-- 11. DEVELOPMENT DOCUMENTS (land papers, surveys, plans) ----
CREATE TABLE IF NOT EXISTS dev_documents (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id    INT UNSIGNED NOT NULL,
  original_name VARCHAR(200) NOT NULL,
  stored_name   VARCHAR(80)  NOT NULL,
  mime          VARCHAR(60)  NOT NULL,
  size_bytes    INT UNSIGNED NOT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_doc_req FOREIGN KEY (request_id) REFERENCES development_requests(id) ON DELETE CASCADE,
  UNIQUE KEY uq_doc_stored (stored_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. DEVELOPMENT INTERESTS ("Express interest" on a project) --
CREATE TABLE IF NOT EXISTS dev_interests (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id  INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NOT NULL,
  message     VARCHAR(500) NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_int_req  FOREIGN KEY (request_id) REFERENCES development_requests(id) ON DELETE CASCADE,
  CONSTRAINT fk_int_user FOREIGN KEY (user_id)    REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY uq_int_user_req (request_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
