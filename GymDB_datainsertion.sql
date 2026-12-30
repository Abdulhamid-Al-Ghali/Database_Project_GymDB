-- Insert Trainers first (no dependencies)
INSERT INTO Trainers VALUES
(1,'Ahmad','Bodybuilding',2500),
(2,'Hassan','CrossFit',3000),
(3,'Nour','Yoga',2200),
(4,'Rita','Cardio',2400),
(5,'Samer','Powerlifting',3200);
GO

-- Insert Members (no longer depends on Trainers)
INSERT INTO Members VALUES
(1,'Bassel','70111111','2025-01-01',80,1.80),
(2,'Ali','70222222','2025-01-03',75,1.75),
(3,'Sara','70333333','2025-01-05',60,1.65),
(4,'John','70444444','2025-01-10',85,1.82),
(5,'Maya','70555555','2025-01-15',58,1.60),
(6,'Omar','70666666','2025-02-01',90,1.85),
(7,'Rami','70777777','2025-02-03',78,1.77),
(8,'Lina','70888888','2025-02-10',55,1.62),
(9,'Nour','70999999','2025-02-14',72,1.73),
(10,'Ziad','70101010','2025-03-01',88,1.84);
GO

-- Assign trainers to members (junction table)
INSERT INTO MemberTrainer VALUES
(1,1),
(2,2),
(3,3),
(4,1),
(5,4),
(6,5),
(7,2),
(8,3),
(9,4),
(10,5);
GO

-- Insert Membership Plans
INSERT INTO MembershipPlans VALUES
(1,'Monthly',1,50),
(2,'Quarterly',3,120),
(3,'SemiAnnual',6,220),
(4,'Yearly',12,400);
GO

-- Insert Subscriptions
INSERT INTO Subscriptions VALUES
(1,1,4,'2025-01-01','2025-12-31'),
(2,2,1,'2025-01-03','2025-02-03'),
(3,3,2,'2025-01-05','2025-04-05'),
(4,4,4,'2025-01-10','2025-12-31'),
(5,5,3,'2025-01-15','2025-07-15'),
(6,6,1,'2025-02-01','2025-03-01'),
(7,7,2,'2025-02-03','2025-05-03'),
(8,8,1,'2025-02-10','2025-03-10');
GO

-- Insert Payments
INSERT INTO Payments VALUES
(1,1,400,'2025-01-01'),
(2,2,50,'2025-01-03'),
(3,3,120,'2025-01-05'),
(4,4,400,'2025-01-10'),
(5,5,220,'2025-01-15'),
(6,6,50,'2025-02-01'),
(7,7,120,'2025-02-03'),
(8,8,50,'2025-02-10');
GO
