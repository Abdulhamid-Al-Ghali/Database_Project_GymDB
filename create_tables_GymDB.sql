CREATE TABLE Trainers
(
    TrainerID INT PRIMARY KEY,
    TrainerName VARCHAR(100),
    Specialty VARCHAR(50),
    Salary MONEY
);
GO

CREATE TABLE Members
(
    MemberID INT PRIMARY KEY,
    FullName VARCHAR(100),
    Phone VARCHAR(20),
    JoinDate DATE,
    Weight DECIMAL(5,2),
    Height DECIMAL(5,2)
);
GO

CREATE TABLE MemberTrainer
(
    MemberID INT,
    TrainerID INT,
    PRIMARY KEY (MemberID, TrainerID),
    FOREIGN KEY (MemberID) REFERENCES Members(MemberID),
    FOREIGN KEY (TrainerID) REFERENCES Trainers(TrainerID)
);
GO

CREATE TABLE MembershipPlans
(
    PlanID INT PRIMARY KEY,
    PlanName VARCHAR(50),
    DurationMonths INT,
    Price MONEY
);
GO

CREATE TABLE Subscriptions
(
    SubscriptionID INT PRIMARY KEY,
    MemberID INT,
    PlanID INT,
    StartDate DATE,
    EndDate DATE,
    FOREIGN KEY (MemberID) REFERENCES Members(MemberID),
    FOREIGN KEY (PlanID) REFERENCES MembershipPlans(PlanID)
);
GO

CREATE TABLE Payments
(
    PaymentID INT PRIMARY KEY,
    MemberID INT,
    Amount MONEY,
    PaymentDate DATE,
    FOREIGN KEY (MemberID) REFERENCES Members(MemberID)
);
GO

CREATE TABLE PaymentLog
(
    PaymentLogID INT IDENTITY(1,1) PRIMARY KEY,
    PaymentID INT,
    MemberID INT,
    Amount MONEY,
    LogDate DATETIME DEFAULT GETDATE()
);
GO
