

CREATE INDEX IX_Members_FullName
ON Members(FullName);
GO

CREATE UNIQUE INDEX IX_Members_Phone
ON Members(Phone);
GO

CREATE INDEX IX_Trainers_TrainerName
ON Trainers(TrainerName);
GO

CREATE INDEX IX_MemberTrainer_TrainerID
ON MemberTrainer(TrainerID);
GO

CREATE INDEX IX_Subscriptions_MemberID
ON Subscriptions(MemberID);
GO

CREATE INDEX IX_Subscriptions_PlanID
ON Subscriptions(PlanID);
GO

CREATE INDEX IX_Payments_MemberID
ON Payments(MemberID);
GO

CREATE INDEX IX_Payments_PaymentDate
ON Payments(PaymentDate);