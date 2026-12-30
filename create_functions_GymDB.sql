USE GymDB;
GO

-- =============================================
-- FUNCTION 1: fn_IsSubscriptionActive
-- Returns 1 if the member has at least one
-- subscription whose EndDate >= today, else 0.
-- =============================================
CREATE FUNCTION fn_IsSubscriptionActive(@MemberID INT)
RETURNS BIT
AS
BEGIN
    DECLARE @IsActive BIT = 0;

    IF EXISTS (
        SELECT 1
        FROM Subscriptions
        WHERE MemberID = @MemberID
          AND EndDate >= CAST(GETDATE() AS DATE)
    )
        SET @IsActive = 1;

    RETURN @IsActive;
END;
GO

-- =============================================
-- FUNCTION 2: fn_GetRemainingDays
-- Returns the number of days remaining on
-- the member's latest active subscription.
-- Returns 0 if no active subscription.
-- =============================================
CREATE FUNCTION fn_GetRemainingDays(@MemberID INT)
RETURNS INT
AS
BEGIN
    DECLARE @Days INT = 0;

    SELECT @Days = DATEDIFF(DAY, CAST(GETDATE() AS DATE), EndDate)
    FROM Subscriptions
    WHERE MemberID = @MemberID
      AND EndDate >= CAST(GETDATE() AS DATE)
    ORDER BY EndDate DESC;
    -- Takes the latest active subscription

    IF @Days IS NULL
        SET @Days = 0;

    RETURN @Days;
END;
GO

-- =============================================
-- FUNCTION 3: fn_GetTotalPayments
-- Returns the total amount a member has paid.
-- =============================================
CREATE FUNCTION fn_GetTotalPayments(@MemberID INT)
RETURNS MONEY
AS
BEGIN
    DECLARE @Total MONEY = 0;

    SELECT @Total = ISNULL(SUM(Amount), 0)
    FROM Payments
    WHERE MemberID = @MemberID;

    RETURN @Total;
END;
GO

-- =============================================
-- FUNCTION 4: fn_GetTrainerMemberCount
-- Returns how many members are assigned to
-- a given trainer.
-- =============================================
CREATE FUNCTION fn_GetTrainerMemberCount(@TrainerID INT)
RETURNS INT
AS
BEGIN
    DECLARE @Count INT = 0;

    SELECT @Count = COUNT(*)
    FROM MemberTrainer
    WHERE TrainerID = @TrainerID;

    RETURN @Count;
END;
GO

-- =============================================
-- FUNCTION 5: fn_GetMonthlyRevenue
-- Returns total payment revenue for a given
-- month and year.
-- =============================================
CREATE FUNCTION fn_GetMonthlyRevenue(@Month INT, @Year INT)
RETURNS MONEY
AS
BEGIN
    DECLARE @Revenue MONEY = 0;

    SELECT @Revenue = ISNULL(SUM(Amount), 0)
    FROM Payments
    WHERE MONTH(PaymentDate) = @Month
      AND YEAR(PaymentDate) = @Year;

    RETURN @Revenue;
END;
GO
