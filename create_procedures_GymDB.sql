USE GymDB;
GO

-- =============================================
-- PROCEDURE 1: sp_AddMember
-- Registers a new member with duplicate phone
-- validation.
-- =============================================
CREATE PROCEDURE sp_AddMember
    @MemberID INT,
    @FullName VARCHAR(100),
    @Phone VARCHAR(20),
    @JoinDate DATE,
    @Weight DECIMAL(5,2),
    @Height DECIMAL(5,2)
AS
BEGIN
    SET NOCOUNT ON;

    -- Check for duplicate phone number
    IF EXISTS (SELECT 1 FROM Members WHERE Phone = @Phone)
    BEGIN
        RAISERROR('A member with this phone number already exists.', 16, 1);
        RETURN;
    END

    INSERT INTO Members (MemberID, FullName, Phone, JoinDate, Weight, Height)
    VALUES (@MemberID, @FullName, @Phone, @JoinDate, @Weight, @Height);

    PRINT 'Member added successfully.';
END;
GO

-- =============================================
-- PROCEDURE 2: sp_UpdateMember
-- Updates a member's information.
-- =============================================
CREATE PROCEDURE sp_UpdateMember
    @MemberID INT,
    @FullName VARCHAR(100) = NULL,
    @Phone VARCHAR(20) = NULL,
    @Weight DECIMAL(5,2) = NULL,
    @Height DECIMAL(5,2) = NULL
AS
BEGIN
    SET NOCOUNT ON;

    -- Check member exists
    IF NOT EXISTS (SELECT 1 FROM Members WHERE MemberID = @MemberID)
    BEGIN
        RAISERROR('Member not found.', 16, 1);
        RETURN;
    END

    -- Check phone uniqueness if changing phone
    IF @Phone IS NOT NULL AND EXISTS (
        SELECT 1 FROM Members
        WHERE Phone = @Phone AND MemberID <> @MemberID
    )
    BEGIN
        RAISERROR('This phone number is already used by another member.', 16, 1);
        RETURN;
    END

    UPDATE Members
    SET FullName = ISNULL(@FullName, FullName),
        Phone    = ISNULL(@Phone, Phone),
        Weight   = ISNULL(@Weight, Weight),
        Height   = ISNULL(@Height, Height)
    WHERE MemberID = @MemberID;

    PRINT 'Member updated successfully.';
END;
GO

-- =============================================
-- PROCEDURE 3: sp_DeleteMember
-- Deletes a member and all related records.
-- Uses TRANSACTION for atomic cascading cleanup.
-- Checks for active subscription first.
-- =============================================
CREATE PROCEDURE sp_DeleteMember
    @MemberID INT
AS
BEGIN
    SET NOCOUNT ON;

    -- Check member exists
    IF NOT EXISTS (SELECT 1 FROM Members WHERE MemberID = @MemberID)
    BEGIN
        RAISERROR('Member not found.', 16, 1);
        RETURN;
    END

    -- Check for active subscription
    IF dbo.fn_IsSubscriptionActive(@MemberID) = 1
    BEGIN
        RAISERROR('Cannot delete member with an active subscription. Wait for expiry or cancel first.', 16, 1);
        RETURN;
    END

    BEGIN TRANSACTION;
    BEGIN TRY
        -- Delete in order: junction table -> subscriptions -> payments -> member
        DELETE FROM MemberTrainer WHERE MemberID = @MemberID;
        DELETE FROM Subscriptions WHERE MemberID = @MemberID;
        DELETE FROM Payments WHERE MemberID = @MemberID;
        DELETE FROM Members WHERE MemberID = @MemberID;

        COMMIT TRANSACTION;
        PRINT 'Member and all related records deleted successfully.';
    END TRY
    BEGIN CATCH
        ROLLBACK TRANSACTION;
        DECLARE @ErrMsg NVARCHAR(4000) = ERROR_MESSAGE();
        RAISERROR(@ErrMsg, 16, 1);
    END CATCH
END;
GO

-- =============================================
-- PROCEDURE 4: sp_AddTrainer
-- Admin registers a new trainer.
-- =============================================
CREATE PROCEDURE sp_AddTrainer
    @TrainerID INT,
    @TrainerName VARCHAR(100),
    @Specialty VARCHAR(50),
    @Salary MONEY
AS
BEGIN
    SET NOCOUNT ON;

    IF EXISTS (SELECT 1 FROM Trainers WHERE TrainerID = @TrainerID)
    BEGIN
        RAISERROR('A trainer with this ID already exists.', 16, 1);
        RETURN;
    END

    INSERT INTO Trainers (TrainerID, TrainerName, Specialty, Salary)
    VALUES (@TrainerID, @TrainerName, @Specialty, @Salary);

    PRINT 'Trainer added successfully.';
END;
GO

-- =============================================
-- PROCEDURE 5: sp_AddSubscription
-- Creates a subscription for a member.
-- Calculates EndDate from the plan's duration.
-- (trg_AutoCalcEndDate is a safety net for
-- direct inserts with NULL EndDate.)
-- =============================================
CREATE PROCEDURE sp_AddSubscription
    @SubscriptionID INT,
    @MemberID INT,
    @PlanID INT,
    @StartDate DATE
AS
BEGIN
    SET NOCOUNT ON;

    -- Validate member exists
    IF NOT EXISTS (SELECT 1 FROM Members WHERE MemberID = @MemberID)
    BEGIN
        RAISERROR('Member not found.', 16, 1);
        RETURN;
    END

    -- Validate plan exists
    IF NOT EXISTS (SELECT 1 FROM MembershipPlans WHERE PlanID = @PlanID)
    BEGIN
        RAISERROR('Membership plan not found.', 16, 1);
        RETURN;
    END

    -- Calculate EndDate from plan duration
    DECLARE @DurationMonths INT;
    SELECT @DurationMonths = DurationMonths FROM MembershipPlans WHERE PlanID = @PlanID;

    DECLARE @EndDate DATE = DATEADD(MONTH, @DurationMonths, @StartDate);

    INSERT INTO Subscriptions (SubscriptionID, MemberID, PlanID, StartDate, EndDate)
    VALUES (@SubscriptionID, @MemberID, @PlanID, @StartDate, @EndDate);

    PRINT 'Subscription created successfully. Ends on: ' + CAST(@EndDate AS VARCHAR);
END;
GO

-- =============================================
-- PROCEDURE 6: sp_RenewSubscription
-- Renews an expired subscription.
-- Uses TRANSACTION: creates new subscription
-- + records payment atomically.
-- =============================================
CREATE PROCEDURE sp_RenewSubscription
    @MemberID INT,
    @PlanID INT
AS
BEGIN
    SET NOCOUNT ON;

    -- Check member exists
    IF NOT EXISTS (SELECT 1 FROM Members WHERE MemberID = @MemberID)
    BEGIN
        RAISERROR('Member not found.', 16, 1);
        RETURN;
    END

    -- Check that current subscription is expired
    IF dbo.fn_IsSubscriptionActive(@MemberID) = 1
    BEGIN
        RAISERROR('Member already has an active subscription. No renewal needed.', 16, 1);
        RETURN;
    END

    -- Validate plan exists
    DECLARE @Price MONEY, @DurationMonths INT;
    SELECT @Price = Price, @DurationMonths = DurationMonths
    FROM MembershipPlans
    WHERE PlanID = @PlanID;

    IF @Price IS NULL
    BEGIN
        RAISERROR('Membership plan not found.', 16, 1);
        RETURN;
    END

    -- Generate new IDs
    DECLARE @NewSubID INT, @NewPayID INT;
    SELECT @NewSubID = ISNULL(MAX(SubscriptionID), 0) + 1 FROM Subscriptions;
    SELECT @NewPayID = ISNULL(MAX(PaymentID), 0) + 1 FROM Payments;

    DECLARE @StartDate DATE = CAST(GETDATE() AS DATE);
    DECLARE @EndDate DATE = DATEADD(MONTH, @DurationMonths, @StartDate);

    BEGIN TRANSACTION;
    BEGIN TRY
        -- Insert new subscription
        INSERT INTO Subscriptions (SubscriptionID, MemberID, PlanID, StartDate, EndDate)
        VALUES (@NewSubID, @MemberID, @PlanID, @StartDate, @EndDate);

        -- Record payment
        INSERT INTO Payments (PaymentID, MemberID, Amount, PaymentDate)
        VALUES (@NewPayID, @MemberID, @Price, @StartDate);

        COMMIT TRANSACTION;
        PRINT 'Subscription renewed successfully. New end date: ' + CAST(@EndDate AS VARCHAR);
    END TRY
    BEGIN CATCH
        ROLLBACK TRANSACTION;
        DECLARE @ErrMsg NVARCHAR(4000) = ERROR_MESSAGE();
        RAISERROR(@ErrMsg, 16, 1);
    END CATCH
END;
GO

-- =============================================
-- PROCEDURE 7: sp_RecordPayment
-- Records a standalone payment for a member.
-- =============================================
CREATE PROCEDURE sp_RecordPayment
    @PaymentID INT,
    @MemberID INT,
    @Amount MONEY,
    @PaymentDate DATE
AS
BEGIN
    SET NOCOUNT ON;

    -- Validate member exists
    IF NOT EXISTS (SELECT 1 FROM Members WHERE MemberID = @MemberID)
    BEGIN
        RAISERROR('Member not found.', 16, 1);
        RETURN;
    END

    -- Amount validation is also enforced by trigger, but check here too
    IF @Amount <= 0
    BEGIN
        RAISERROR('Payment amount must be greater than zero.', 16, 1);
        RETURN;
    END

    INSERT INTO Payments (PaymentID, MemberID, Amount, PaymentDate)
    VALUES (@PaymentID, @MemberID, @Amount, @PaymentDate);

    PRINT 'Payment recorded successfully.';
END;
GO

-- =============================================
-- PROCEDURE 8: sp_AssignTrainer
-- Member chooses a trainer.
-- Validates no duplicate assignment.
-- =============================================
CREATE PROCEDURE sp_AssignTrainer
    @MemberID INT,
    @TrainerID INT
AS
BEGIN
    SET NOCOUNT ON;

    -- Validate member exists
    IF NOT EXISTS (SELECT 1 FROM Members WHERE MemberID = @MemberID)
    BEGIN
        RAISERROR('Member not found.', 16, 1);
        RETURN;
    END

    -- Validate trainer exists
    IF NOT EXISTS (SELECT 1 FROM Trainers WHERE TrainerID = @TrainerID)
    BEGIN
        RAISERROR('Trainer not found.', 16, 1);
        RETURN;
    END

    -- Check if already assigned
    IF EXISTS (
        SELECT 1 FROM MemberTrainer
        WHERE MemberID = @MemberID AND TrainerID = @TrainerID
    )
    BEGIN
        RAISERROR('This trainer is already assigned to this member.', 16, 1);
        RETURN;
    END

    INSERT INTO MemberTrainer (MemberID, TrainerID)
    VALUES (@MemberID, @TrainerID);

    PRINT 'Trainer assigned successfully.';
END;
GO

-- =============================================
-- PROCEDURE 9: sp_UnassignTrainer
-- Member removes a trainer assignment.
-- =============================================
CREATE PROCEDURE sp_UnassignTrainer
    @MemberID INT,
    @TrainerID INT
AS
BEGIN
    SET NOCOUNT ON;

    -- Check if the assignment exists
    IF NOT EXISTS (
        SELECT 1 FROM MemberTrainer
        WHERE MemberID = @MemberID AND TrainerID = @TrainerID
    )
    BEGIN
        RAISERROR('This trainer is not assigned to this member.', 16, 1);
        RETURN;
    END

    DELETE FROM MemberTrainer
    WHERE MemberID = @MemberID AND TrainerID = @TrainerID;

    PRINT 'Trainer unassigned successfully.';
END;
GO

-- =============================================
-- PROCEDURE 10: sp_SearchTrainers
-- Searches trainers by name or specialty.
-- Shows member count per trainer to help
-- members choose (less busy = more attention).
-- =============================================
CREATE PROCEDURE sp_SearchTrainers
    @SearchTerm VARCHAR(100)
AS
BEGIN
    SET NOCOUNT ON;

    SELECT
        T.TrainerID,
        T.TrainerName,
        T.Specialty,
        dbo.fn_GetTrainerMemberCount(T.TrainerID) AS CurrentMembers
    FROM Trainers T
    WHERE T.TrainerName LIKE '%' + @SearchTerm + '%'
       OR T.Specialty LIKE '%' + @SearchTerm + '%'
    ORDER BY T.TrainerName;
END;
GO

-- =============================================
-- PROCEDURE 11: sp_GetMemberReport
-- Full report for a single member: personal
-- info, subscription status, payment history,
-- and assigned trainers.
-- =============================================
CREATE PROCEDURE sp_GetMemberReport
    @MemberID INT
AS
BEGIN
    SET NOCOUNT ON;

    -- Check member exists
    IF NOT EXISTS (SELECT 1 FROM Members WHERE MemberID = @MemberID)
    BEGIN
        RAISERROR('Member not found.', 16, 1);
        RETURN;
    END

    -- Member info + subscription status
    SELECT
        M.MemberID,
        M.FullName,
        M.Phone,
        M.JoinDate,
        M.Weight,
        M.Height,
        dbo.fn_IsSubscriptionActive(M.MemberID) AS IsActive,
        dbo.fn_GetRemainingDays(M.MemberID) AS DaysRemaining,
        dbo.fn_GetTotalPayments(M.MemberID) AS TotalPaid
    FROM Members M
    WHERE M.MemberID = @MemberID;

    -- Subscription history
    SELECT
        S.SubscriptionID,
        MP.PlanName,
        MP.Price,
        S.StartDate,
        S.EndDate
    FROM Subscriptions S
    INNER JOIN MembershipPlans MP
        ON S.PlanID = MP.PlanID
    WHERE S.MemberID = @MemberID
    ORDER BY S.StartDate DESC;

    -- Payment history
    SELECT
        P.PaymentID,
        P.Amount,
        P.PaymentDate
    FROM Payments P
    WHERE P.MemberID = @MemberID
    ORDER BY P.PaymentDate DESC;

    -- Assigned trainers
    SELECT
        T.TrainerID,
        T.TrainerName,
        T.Specialty
    FROM Trainers T
    INNER JOIN MemberTrainer MT
        ON T.TrainerID = MT.TrainerID
    WHERE MT.MemberID = @MemberID;
END;
GO
