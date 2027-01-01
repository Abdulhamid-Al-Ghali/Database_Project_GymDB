USE GymDB;
GO

-- Users table for authentication
IF NOT EXISTS (SELECT 1 FROM sys.tables WHERE name = 'Users')
BEGIN
    CREATE TABLE Users
    (
        UserID INT IDENTITY(1,1) PRIMARY KEY,
        Username VARCHAR(50) UNIQUE NOT NULL,
        PasswordHash VARCHAR(255) NOT NULL,
        FullName VARCHAR(100) NOT NULL,
        Role VARCHAR(20) NOT NULL CHECK (Role IN ('GymAdmin', 'Receptionist', 'TrainerRole', 'MemberRole')),
        LinkedID INT NULL,  -- Links to MemberID or TrainerID depending on role
        CreatedAt DATETIME DEFAULT GETDATE()
    );
END;
GO

-- ============================================================
-- Admin & receptionist accounts
-- ============================================================
IF NOT EXISTS (SELECT 1 FROM Users WHERE Username = 'admin')
    INSERT INTO Users (Username, PasswordHash, FullName, Role)
    VALUES ('admin', 'admin123', 'Administrator', 'GymAdmin');
GO

IF NOT EXISTS (SELECT 1 FROM Users WHERE Username = 'receptionist')
    INSERT INTO Users (Username, PasswordHash, FullName, Role)
    VALUES ('receptionist', 'recep123', 'Front Desk', 'Receptionist');
GO

-- ============================================================
-- Auto-create accounts for ALL existing trainers
-- Username = lowercase trainer name, Password = name + "123"
-- ============================================================
INSERT INTO Users (Username, PasswordHash, FullName, Role, LinkedID)
SELECT
    LOWER(t.TrainerName),              -- username: ahmad, hassan, etc.
    LOWER(t.TrainerName) + '123',      -- password: ahmad123, hassan123, etc.
    t.TrainerName,
    'TrainerRole',
    t.TrainerID
FROM Trainers t
WHERE NOT EXISTS (
    SELECT 1 FROM Users u
    WHERE u.LinkedID = t.TrainerID AND u.Role = 'TrainerRole'
);
GO

-- ============================================================
-- Auto-create accounts for ALL existing members
-- Username = lowercase member name, Password = name + "123"
-- ============================================================
INSERT INTO Users (Username, PasswordHash, FullName, Role, LinkedID)
SELECT
    LOWER(m.FullName),                 -- username: bassel, ali, sara, etc.
    LOWER(m.FullName) + '123',         -- password: bassel123, ali123, sara123, etc.
    m.FullName,
    'MemberRole',
    m.MemberID
FROM Members m
WHERE NOT EXISTS (
    SELECT 1 FROM Users u
    WHERE u.LinkedID = m.MemberID AND u.Role = 'MemberRole'
);
GO

-- ============================================================
-- Stored procedure for user registration
-- ============================================================
IF OBJECT_ID('sp_RegisterUser', 'P') IS NOT NULL DROP PROCEDURE sp_RegisterUser;
GO

CREATE PROCEDURE sp_RegisterUser
    @Username VARCHAR(50),
    @Password VARCHAR(255),
    @FullName VARCHAR(100),
    @Role VARCHAR(20),
    @LinkedID INT = NULL
AS
BEGIN
    SET NOCOUNT ON;

    IF EXISTS (SELECT 1 FROM Users WHERE Username = @Username)
    BEGIN
        RAISERROR('Username already taken.', 16, 1);
        RETURN;
    END;

    IF @Role NOT IN ('GymAdmin', 'Receptionist', 'TrainerRole', 'MemberRole')
    BEGIN
        RAISERROR('Invalid role.', 16, 1);
        RETURN;
    END;

    INSERT INTO Users (Username, PasswordHash, FullName, Role, LinkedID)
    VALUES (@Username, @Password, @FullName, @Role, @LinkedID);

    SELECT SCOPE_IDENTITY() AS NewUserID;
END;
GO
