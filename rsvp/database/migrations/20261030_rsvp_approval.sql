USE princess_mark_rsvp;

ALTER TABLE rsvps
    ADD COLUMN approval_status ENUM('pending', 'accepted', 'rejected') NOT NULL DEFAULT 'pending' AFTER attendance,
    ADD KEY idx_rsvps_approval_status (approval_status);

UPDATE rsvps
SET approval_status = CASE
    WHEN attendance = 'accepts' THEN 'accepted'
    ELSE 'rejected'
END;
