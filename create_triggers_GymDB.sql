USE GymDB;
GO

-- =============================================
-- TRIGGER 1: trg_AutoCalcEndDate
-- Safety net: if a subscription is inserted
-- with a NULL EndDate, auto-calculate it from
-- StartDate + the plan's DurationMonths.
-- =============================================
CREATE TRIGGER trg_AutoCalcEndDate
ON Subscriptions
AFTER INSERT
AS
BEGIN
    SET NOCOUNT ON;

    UPDATE S
    SET S.EndDate = DATEADD(MONTH, MP.DurationMonths, I.StartDate)
    FROM Subscriptions S
    INNER JOIN inserted I
        ON S.SubscriptionID = I.SubscriptionID
    INNER JOIN MembershipPlans MP
        ON I.PlanID = MP.PlanID
    WHERE I.EndDate IS NULL;
END;
GO

-- =============================================
-- TRIGGER 2: trg_PreventDeleteActiveMember
-- Prevents deleting a member who still has an
-- active (non-expired) subscription.
-- Direct DELETE statements are blocked;
-- sp_DeleteMember handles authorized cleanup.
-- =============================================
CREATE TRIGGER trg_PreventDeleteActiveMember
ON Members
INSTEAD OF DELETE
AS
BEGIN
    SET NOCOUNT ON;

    -- Check if any of the members being deleted have active subscriptions
    IF EXISTS (
        SELECT 1
        FROM deleted D
        INNER JOIN Subscriptions S
            ON D.MemberID = S.MemberID
        WHERE S.EndDate >= CAST(GETDATE() AS DATE)
    )
    BEGIN
        RAISERROR('Cannot delete a member with an active subscription. Use sp_DeleteMember for authorized removal.', 16, 1);
        RETURN;
    END

    -- If no active subscriptions, allow the delete
    DELETE M
    FROM Members M
    INNER JOIN deleted D
        ON M.MemberID = D.MemberID;
END;
GO

-- =============================================
-- TRIGGER 3: trg_AfterPaymentInsert
-- Merged trigger on Payments INSERT:
--   Step 1: Validates Amount > 0
--   Step 2: Logs to PaymentLog audit table
-- Merged to avoid trigger ordering issues.
-- =============================================
CREATE TRIGGER trg_AfterPaymentInsert
ON Payments
AFTER INSERT
AS
BEGIN
    SET NOCOUNT ON;

    -- Step 1: Validate payment amount
    IF EXISTS (
        SELECT 1
        FROM inserted
        WHERE Amount <= 0
    )
    BEGIN
        RAISERROR('Payment amount must be greater than zero.', 16, 1);
        ROLLBACK TRANSACTION;
        RETURN;
    END

    -- Step 2: Log the payment to the audit table
    INSERT INTO PaymentLog (PaymentID, MemberID, Amount)
    SELECT PaymentID, MemberID, Amount
    FROM inserted;
END;
GO
