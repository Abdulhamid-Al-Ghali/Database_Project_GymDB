# GymDB - Gym Management System

**Course:** I3306 — Database 2  
**Students:** Abdulhamid Al Ghali (115622) & Bassel El Ezzi (115581)

## Overview
A complete Gym Management System built with **SQL Server** (backend) and **PHP** (web frontend). The system manages members, trainers, subscriptions, payments, and trainer assignments with role-based access control.

## Database Schema
- **Members** — gym members with personal info
- **Trainers** — trainers with specialization and salary
- **MemberTrainer** — many-to-many junction table (member picks their trainer)
- **MembershipPlans** — subscription plans with duration and pricing
- **Subscriptions** — member subscriptions tied to plans
- **Payments** — payment records
- **PaymentLog** — audit trail for payments (populated by trigger)

## SQL Scripts (Execute in order)
1. `create_GymDB.sql` — Create the database
2. `create_tables_GymDB.sql` — Create all tables
3. `create_indexes_GymDB.sql` — Create performance indexes
4. `GymDB_datainsertion.sql` — Insert sample data
5. `create_views_GymDB.sql` — Create views
6. `create_functions_GymDB.sql` — 5 scalar functions
7. `create_triggers_GymDB.sql` — 3 triggers (AFTER + INSTEAD OF)
8. `create_procedures_GymDB.sql` — 11 stored procedures
9. `create_privileges_GymDB.sql` — 4 roles with GRANT/DENY

## Web Application
The `web/` folder contains a PHP web frontend with role-based access.

### Pages
| Page | Access | Description |
|------|--------|-------------|
| Login | Public | Role-based login |
| Dashboard | All | Role-aware quick links |
| Members | Admin, Receptionist | CRUD members |
| Trainers | All | Search/browse trainers |
| Subscriptions | Admin, Receptionist | Create/renew subscriptions |
| Payments | Admin, Receptionist | Record payments |
| Assign Trainer | Admin, Receptionist, Member | Pick/change trainer |
| Reports | Admin, Receptionist | Revenue & audit log |
| My Members | Trainer | View assigned members |
| My Profile | Member | View own data |

### Roles
- **GymAdmin** — full access
- **Receptionist** — manage members, subscriptions, payments (no salary visibility)
- **TrainerRole** — view assigned members
- **MemberRole** — browse trainers, pick/drop trainer, view own profile

### Setup
1. Run all SQL scripts in order on SQL Server
2. Install PHP with the `sqlsrv` extension
3. Update `web/includes/config.php` with your SQL Server credentials
4. Serve the `web/` folder with Apache/Nginx/PHP built-in server

### Demo Credentials
| Username | Password | Role |
|----------|----------|------|
| admin | admin123 | GymAdmin |
| receptionist | recep123 | Receptionist |
| trainer1 | trainer123 | TrainerRole |
| member1 | member123 | MemberRole |
