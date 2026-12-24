-- Applicants no longer verify their email, so applications that were waiting for it go to review.
UPDATE student_applications SET status = 'pending', verification_token = NULL, verification_expires = NULL
WHERE status = 'pending_verification';
