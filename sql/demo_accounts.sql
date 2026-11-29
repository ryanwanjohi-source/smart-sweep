-- Add or refresh the documented Smart Sweep demo accounts without
-- dropping tables or changing unrelated account records.
-- Requires the users table to have email and estate columns.

INSERT INTO users (full_name, username, email, estate, password_hash, role, phone, status) VALUES
('Ryan Wachira',  'admin',    'admin@smartsweep.test',    NULL,       '$2y$10$/SiuhpgUGGlas1fUcsU6..92gk4NFo3DCsDOSQEdjECfIeGX8ZjLi', 'Administrator',     '0712 345 678', 'Active'),
('David Kamau',   'dkamau',   'dkamau@smartsweep.test',   NULL,       '$2y$10$Qz9VnM1ePF0f.OGE1xg1j.grkFdD.o/bmEPz/cB6ENlkIpCyte2Hu', 'Dispatcher',        '0733 218 540', 'Active'),
('James Mwangi',  'jmwangi',  'jmwangi@smartsweep.test',  NULL,       '$2y$10$okgch/geweD5K7PCTswbS.9VNhvoKz7.HLeh1t.vF3RU.mLxL5HH2', 'Collection Driver', '0701 884 236', 'Active'),
('Peter Otieno',  'potieno',  'potieno@smartsweep.test',  NULL,       '$2y$10$/YjmN9H08q.990x7SCtgRumU5oRxg7RUZjr03qKEfSe4VQ/9XPOfO', 'Collection Driver', '0740 663 128', 'Active'),
('Ann Wambui',    'awambui',  'awambui@smartsweep.test',  NULL,       '$2y$10$LRTpa8d1SwvB7Vf3DYEZ7u.2PX2hosjTkMD.xE6zuo4S0YANbipHK', 'Accountant',        '0722 450 917', 'Active'),
('Grace Achieng', 'gachieng', 'gachieng@smartsweep.test', 'Kilimani', '$2y$10$r4cCtGl6Rptsg.iMMORY..K3xuOW1BEmq9IpR.EDc0SD4B.Wf04LK', 'Resident',          '0715 902 344', 'Active'),
('Faith Njeri',   'fnjeri',   'fnjeri@smartsweep.test',   'Ruaka',    '$2y$10$iTysqNKQkosDLFlFyHhduu7FmhwYEjxQfngy1cbsqGxFi7WVlmluq', 'Resident',          '0768 117 205', 'Unpaid Invoice'),
('John Kiprop',   'jkiprop',  'jkiprop@smartsweep.test',  'Karen',    '$2y$10$m0rgC0Fb9qftqEWpndmblOgremDPRIr7EXFr8zAwLOZQHzNwtXMM2', 'Resident',          '0790 554 731', 'Active')
ON DUPLICATE KEY UPDATE
    full_name = VALUES(full_name),
    email = VALUES(email),
    estate = VALUES(estate),
    password_hash = VALUES(password_hash),
    role = VALUES(role),
    phone = VALUES(phone),
    status = VALUES(status);
