CREATE TABLE IF NOT EXISTS support_queue (
  conversation_id INT PRIMARY KEY,
  message_id INT NOT NULL,
  topic ENUM('payment','refund','staff') NOT NULL,
  FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
  FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE
);
