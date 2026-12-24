-- For certificate tests on a fresh disposable demo database only.
UPDATE students SET training_status='completed',
    siwes_start_date='2025-02-01', siwes_end_date='2025-04-30' WHERE id=2;
