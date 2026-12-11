USE princess_mark_rsvp;

CREATE TABLE IF NOT EXISTS rsvp_guests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    rsvp_id BIGINT UNSIGNED NOT NULL,
    guest_position TINYINT UNSIGNED NOT NULL,
    guest_name VARCHAR(120) NOT NULL,
    approval_status ENUM('pending', 'accepted', 'rejected') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_rsvp_guests_position (rsvp_id, guest_position),
    KEY idx_rsvp_guests_approval_status (approval_status),
    CONSTRAINT fk_rsvp_guests_rsvp
        FOREIGN KEY (rsvp_id) REFERENCES rsvps (id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO rsvp_guests (rsvp_id, guest_position, guest_name, approval_status)
SELECT id, 0, guest_name, approval_status
FROM rsvps
WHERE attendance = 'accepts';

INSERT IGNORE INTO rsvp_guests (rsvp_id, guest_position, guest_name, approval_status)
SELECT r.id,
       guest_positions.guest_position,
       JSON_UNQUOTE(JSON_EXTRACT(r.additional_guest_names, CONCAT('$[', guest_positions.guest_position - 1, ']'))),
       r.approval_status
FROM rsvps AS r
JOIN (
    SELECT 1 AS guest_position UNION ALL SELECT 2 UNION ALL SELECT 3
    UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
    UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
) AS guest_positions
    ON guest_positions.guest_position <= JSON_LENGTH(r.additional_guest_names)
WHERE r.attendance = 'accepts'
  AND r.additional_guest_names IS NOT NULL;
