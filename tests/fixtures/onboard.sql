-- Disposable demo databases only. Leave maryam on the first-login path.
UPDATE users SET must_change_password = 0
WHERE username IN ('admin', 'manager1', 'instructor1', 'student1');
