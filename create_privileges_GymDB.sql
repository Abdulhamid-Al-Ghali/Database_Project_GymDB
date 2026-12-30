USE GymDB;
GO

-- =============================================
-- ROLE 1: GymAdmin (full control over everything)
-- =============================================
IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = 'GymAdmin' AND type = 'R')
    CREATE ROLE GymAdmin;
GO

-- Tables
GRANT SELECT, INSERT, UPDATE, DELETE ON Members TO GymAdmin;
GRANT SELECT, INSERT, UPDATE, DELETE ON Trainers TO GymAdmin;
GRANT SELECT, INSERT, UPDATE, DELETE ON MemberTrainer TO GymAdmin;
GRANT SELECT, INSERT, UPDATE, DELETE ON MembershipPlans TO GymAdmin;
GRANT SELECT, INSERT, UPDATE, DELETE ON Subscriptions TO GymAdmin;
GRANT SELECT, INSERT, UPDATE, DELETE ON Payments TO GymAdmin;
GRANT SELECT ON PaymentLog TO GymAdmin;

-- Views
GRANT SELECT ON vw_MemberSubscriptions TO GymAdmin;
GRANT SELECT ON vw_MemberPayments TO GymAdmin;
GRANT SELECT ON vw_TrainerMembers TO GymAdmin;
GRANT SELECT ON vw_ActiveSubscriptions TO GymAdmin;

-- All stored procedures
GRANT EXECUTE ON dbo.sp_AddMember TO GymAdmin;
GRANT EXECUTE ON dbo.sp_UpdateMember TO GymAdmin;
GRANT EXECUTE ON dbo.sp_DeleteMember TO GymAdmin;
GRANT EXECUTE ON dbo.sp_AddTrainer TO GymAdmin;
GRANT EXECUTE ON dbo.sp_AddSubscription TO GymAdmin;
GRANT EXECUTE ON dbo.sp_RenewSubscription TO GymAdmin;
GRANT EXECUTE ON dbo.sp_RecordPayment TO GymAdmin;
GRANT EXECUTE ON dbo.sp_AssignTrainer TO GymAdmin;
GRANT EXECUTE ON dbo.sp_UnassignTrainer TO GymAdmin;
GRANT EXECUTE ON dbo.sp_SearchTrainers TO GymAdmin;
GRANT EXECUTE ON dbo.sp_GetMemberReport TO GymAdmin;

-- All functions
GRANT EXECUTE ON dbo.fn_IsSubscriptionActive TO GymAdmin;
GRANT EXECUTE ON dbo.fn_GetRemainingDays TO GymAdmin;
GRANT EXECUTE ON dbo.fn_GetTotalPayments TO GymAdmin;
GRANT EXECUTE ON dbo.fn_GetTrainerMemberCount TO GymAdmin;
GRANT EXECUTE ON dbo.fn_GetMonthlyRevenue TO GymAdmin;
GO

-- =============================================
-- ROLE 2: Receptionist
-- Manages members, subscriptions, payments.
-- Cannot see trainer salaries or delete members.
-- =============================================
IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = 'Receptionist' AND type = 'R')
    CREATE ROLE Receptionist;
GO

-- Tables
GRANT SELECT, INSERT, UPDATE ON Members TO Receptionist;
GRANT SELECT ON Trainers(TrainerID, TrainerName, Specialty) TO Receptionist;
DENY SELECT ON Trainers(Salary) TO Receptionist;
GRANT SELECT ON MemberTrainer TO Receptionist;
GRANT SELECT, INSERT ON Subscriptions TO Receptionist;
GRANT SELECT, INSERT ON Payments TO Receptionist;
GRANT SELECT ON MembershipPlans TO Receptionist;
GRANT SELECT ON PaymentLog TO Receptionist;

-- Views
GRANT SELECT ON vw_MemberSubscriptions TO Receptionist;
GRANT SELECT ON vw_MemberPayments TO Receptionist;
GRANT SELECT ON vw_TrainerMembers TO Receptionist;
GRANT SELECT ON vw_ActiveSubscriptions TO Receptionist;

-- Procedures (no sp_DeleteMember, no sp_AddTrainer)
GRANT EXECUTE ON dbo.sp_AddMember TO Receptionist;
GRANT EXECUTE ON dbo.sp_UpdateMember TO Receptionist;
GRANT EXECUTE ON dbo.sp_AddSubscription TO Receptionist;
GRANT EXECUTE ON dbo.sp_RenewSubscription TO Receptionist;
GRANT EXECUTE ON dbo.sp_RecordPayment TO Receptionist;
GRANT EXECUTE ON dbo.sp_AssignTrainer TO Receptionist;
GRANT EXECUTE ON dbo.sp_UnassignTrainer TO Receptionist;
GRANT EXECUTE ON dbo.sp_SearchTrainers TO Receptionist;
GRANT EXECUTE ON dbo.sp_GetMemberReport TO Receptionist;

-- Functions
GRANT EXECUTE ON dbo.fn_IsSubscriptionActive TO Receptionist;
GRANT EXECUTE ON dbo.fn_GetRemainingDays TO Receptionist;
GRANT EXECUTE ON dbo.fn_GetTotalPayments TO Receptionist;
GRANT EXECUTE ON dbo.fn_GetTrainerMemberCount TO Receptionist;
GRANT EXECUTE ON dbo.fn_GetMonthlyRevenue TO Receptionist;
GO

-- =============================================
-- ROLE 3: TrainerRole
-- Read-only: sees assigned members, plans,
-- active subscriptions. No salary, no payments,
-- no write access.
-- =============================================
IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = 'TrainerRole' AND type = 'R')
    CREATE ROLE TrainerRole;
GO

-- Tables (read-only, no salary)
GRANT SELECT ON Members(MemberID, FullName, Phone, Weight, Height) TO TrainerRole;
GRANT SELECT ON MemberTrainer TO TrainerRole;
GRANT SELECT ON MembershipPlans TO TrainerRole;
GRANT SELECT ON Subscriptions(SubscriptionID, MemberID, PlanID, StartDate, EndDate) TO TrainerRole;

-- Views
GRANT SELECT ON vw_TrainerMembers TO TrainerRole;
GRANT SELECT ON vw_ActiveSubscriptions TO TrainerRole;

-- Procedures (search and view only)
GRANT EXECUTE ON dbo.sp_SearchTrainers TO TrainerRole;

-- Functions
GRANT EXECUTE ON dbo.fn_GetTrainerMemberCount TO TrainerRole;
GRANT EXECUTE ON dbo.fn_GetRemainingDays TO TrainerRole;
GO

-- =============================================
-- ROLE 4: MemberRole
-- Browse trainers (no salary), pick/drop their
-- trainer, view own subscriptions and payments,
-- read membership plans.
-- =============================================
IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = 'MemberRole' AND type = 'R')
    CREATE ROLE MemberRole;
GO

-- Tables
GRANT SELECT ON Trainers(TrainerID, TrainerName, Specialty) TO MemberRole;
DENY SELECT ON Trainers(Salary) TO MemberRole;
GRANT SELECT, INSERT, DELETE ON MemberTrainer TO MemberRole;
GRANT SELECT ON MembershipPlans TO MemberRole;
GRANT SELECT ON Subscriptions(SubscriptionID, MemberID, PlanID, StartDate, EndDate) TO MemberRole;
GRANT SELECT ON Payments(PaymentID, MemberID, Amount, PaymentDate) TO MemberRole;

-- Views
GRANT SELECT ON vw_MemberSubscriptions TO MemberRole;
GRANT SELECT ON vw_MemberPayments TO MemberRole;
GRANT SELECT ON vw_ActiveSubscriptions TO MemberRole;

-- Procedures
GRANT EXECUTE ON dbo.sp_AssignTrainer TO MemberRole;
GRANT EXECUTE ON dbo.sp_UnassignTrainer TO MemberRole;
GRANT EXECUTE ON dbo.sp_SearchTrainers TO MemberRole;

-- Functions
GRANT EXECUTE ON dbo.fn_GetRemainingDays TO MemberRole;
GRANT EXECUTE ON dbo.fn_IsSubscriptionActive TO MemberRole;
GO
