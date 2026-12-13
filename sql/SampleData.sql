
INSERT INTO co_op_coordinator VALUES
(1, 'John Doe', 'john@example.com'),
(2, 'Jane Doe', 'jane@example.com');

INSERT INTO employer VALUES
(1, 'Suncor Energy', 'hr@suncor.example', '709-555-0101'),
(2, 'Virtual Marine', 'hr@virtualmarine.example', '709-555-0102'),
(3, 'Verafin', 'hr@verafin.example', '709-555-0103');

INSERT INTO student VALUES
(101, TRUE, 3.5, 'Jacob'),
(102, FALSE, 3.2, 'Kyle'),
(103, FALSE, 3.7, 'Levi'),
(104, FALSE, 2.9, 'Lucy');

INSERT INTO positions VALUES
(1, 50000, 'St. John''s', 'Data Analyst', 1, TRUE, 'Approved'),
(2, 45000, 'St. John''s', 'Software Tester', 1, FALSE, 'Approved'),
(3, 55000, 'St. John''s', 'Software Developer', 2, FALSE, 'Approved'),
(4, 42000, 'Mount Pearl', 'IT Support', 2, FALSE, 'Pending'),
(5, 48000, 'Halifax', 'Database Analyst', 1, FALSE, 'Pending'),
(6, 40000, 'Paradise', 'Network Technician', 2, FALSE, 'Rejected');
(7, 52000, 'Halifax', 'Systems Analyst', 1, FALSE, 'Approved');

INSERT INTO offer VALUES
(1, 1),
(2, 2),
(3, 3),
(4, 2),
(5, 1),
(6, 3);
(7, 1);

INSERT INTO workterm VALUES
(1, 101, 1, '2026-05-04', '2026-08-28', 90);

INSERT INTO apply_to VALUES
(1, '2026-03-01', 101, 1),
(2, '2026-11-15', 102, 2),
(3, '2026-11-16', 103, 3),
(4, '2026-11-17', 104, 2),
(5, '2026-11-18', 102, 3);
