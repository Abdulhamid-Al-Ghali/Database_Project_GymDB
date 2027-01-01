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

-- Insert default admin account (password: admin123)
-- Using plain text for demo purposes; in production use hashed passwords
IF NOT EXISTS (SELECT 1 FROM Users WHERE Username = 'admin')
BEGIN
    INSERT INTO Users (Username, PasswordHash, FullName, Role)
    VALUES ('admin', 'admin123', 'Administrator', 'GymAdmin');
END;
GO

-- Insert demo accounts matching existing data
IF NOT EXISTS (SELECT 1 FROM Users WHERE Username = 'receptionist')
BEGIN
    INSERT INTO Users (Username, PasswordHash, FullName, Role)
    VALUES ('receptionist', 'recep123', 'Front Desk', 'Receptionist');
END;
GO

IF NOT EXISTS (SELECT 1 FROM Users WHERE Username = 'trainer1')
BEGIN
    INSERT INTO Users (Username, PasswordHash, FullName, Role, LinkedID)
    VALUES ('trainer1', 'trainer123', 'Ahmad', 'TrainerRole', 1);
END;
GO

IF NOT EXISTS (SELECT 1 FROM Users WHERE Username = 'trainer2')
BEGIN
    INSERT INTO Users (Username, PasswordHash, FullName, Role, LinkedID)
    VALUES ('trainer2', 'trainer123', 'Hassan', 'TrainerRole', 2);
END;
GO

IF NOT EXISTS (SELECT 1 FROM Users WHERE Username = 'member1')
BEGIN
    INSERT INTO Users (Username, PasswordHash, FullName, Role, LinkedID)
    VALUES ('member1', 'member123', 'Bassel', 'MemberRole', 1);
END;
GO

IF NOT EXISTS (SELECT 1 FROM Users WHERE Username = 'member2')
BEGIN
    INSERT INTO Users (Username, PasswordHash, FullName, Role, LinkedID)
    VALUES ('member2', 'member123', 'Ali', 'MemberRole', 2);
END;
GO

-- Stored procedure for user registration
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
