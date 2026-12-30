

CREATE VIEW vw_MemberSubscriptions
AS
SELECT
    M.MemberID,
    M.FullName,
    MP.PlanName,
    MP.Price,
    S.StartDate,
    S.EndDate
FROM Members M
INNER JOIN Subscriptions S
    ON M.MemberID = S.MemberID
INNER JOIN MembershipPlans MP
    ON S.PlanID = MP.PlanID;
GO

CREATE VIEW vw_MemberPayments
AS
SELECT
    M.MemberID,
    M.FullName,
    P.PaymentID,
    P.Amount,
    P.PaymentDate
FROM Members M
INNER JOIN Payments P
    ON M.MemberID = P.MemberID;
GO

CREATE VIEW vw_TrainerMembers
AS
SELECT
    T.TrainerID,
    T.TrainerName,
    M.MemberID,
    M.FullName
FROM Trainers T
INNER JOIN MemberTrainer MT
    ON T.TrainerID = MT.TrainerID
INNER JOIN Members M
    ON MT.MemberID = M.MemberID;
GO

CREATE VIEW vw_ActiveSubscriptions
AS
SELECT
    M.MemberID,
    M.FullName,
    MP.PlanName,
    S.StartDate,
    S.EndDate
FROM Members M
INNER JOIN Subscriptions S
    ON M.MemberID = S.MemberID
INNER JOIN MembershipPlans MP
    ON S.PlanID = MP.PlanID
WHERE S.EndDate >= GETDATE();
