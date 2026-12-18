-- Chọn đúng CSDL PhòngTrọ cũ trước khi chạy. Giữ nguyên lịch sử.
ALTER TABLE rooms ADD COLUMN IF NOT EXISTS deleted_at DATETIME NULL;
