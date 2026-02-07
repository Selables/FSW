# Implementation Plan - FCaMS Sport Web (FSW)

## Overview
This is a Minimum Viable Product (MVP) for the FCaMS Sports Registration System. The system allows Sport Representatives to register teams and players, Admins to manage and approve registrations, and the Public to view registered teams (without player details).

## Tech Stack
- **Frontend**: HTML5, CSS3 (Custom Premium Design), JavaScript
- **Backend**: PHP (Vanilla)
- **Database**: MySQL

## Database Schema (`database.sql`)
1.  **users**: `id`, `email`, `password`, `role` (admin/rep), `created_at`
2.  **teams**: `id`, `rep_id`, `name`, `department`, `sport_category`, `logo_path`, `status` (pending/approved/rejected), `created_at`
3.  **players**: `id`, `team_id`, `name`, `jersey_number`, `position`, `created_at`

## Directory Structure
```
/
├── config.php              # Database connection
├── database.sql            # SQL Schema
├── index.php               # Public Home (Team List)
├── login.php               # Login Page
├── logout.php              # Logout Logic
├── register.php            # (Optional) Rep Registration for MVP simplicity
├── dashboard_rep.php       # Sport Rep Dashboard (Manage Team/Players)
├── dashboard_admin.php     # Admin Dashboard (View/Approve/Reject)
├── action.php              # Handle form submissions (POST)
├── assets/
│   ├── css/
│   │   └── style.css       # Premium Glassmorphism Design
│   ├── js/
│   │   └── main.js         # UI Interactions
│   └── uploads/            # Team Logos
```

## Features & Logic

### 1. Public Website (`index.php`)
-   **View**: Grid of cards displaying Approved teams.
-   **Data**: Team Name, Department, Sport, Logo.
-   **Restriction**: No player data shown.

### 2. Authentication (`login.php`)
-   **Roles**: Admin, Sport Rep.
-   **Logic**: Simple session-based auth.

### 3. Sport Rep Dashboard (`dashboard_rep.php`)
-   **Create/Edit Team**: Upload logo, set name/dept/sport.
-   **Manage Players**: Add/Remove players (Name, Jersey, Position).
-   **Status**: View approval status.

### 4. Admin Dashboard (`dashboard_admin.php`)
-   **Table View**: All teams with Status.
-   **Actions**: Approve/Reject buttons.
-   **Details**: Modal or Expandable row to see Players.

## UI/UX Design Strategy
-   **Theme**: Dark/Modern FCaMS Faculty Theme (Deep Blue/Purple gradients).
-   **Glassmorphism**: Translucent cards for teams and dashboard panels.
-   **Typography**: Inter or Roboto (Google Fonts).
-   **Status Indicators**: Color-coded badges (Green=Approved, Yellow=Pending).

## Step-by-Step Implementation
1.  **Database**: Create `database.sql`.
2.  **Config**: Setup `config.php`.
3.  **Styles**: Build `assets/css/style.css` with premium tokens.
4.  **Auth**: Implement `login.php` and user seeding in SQL.
5.  **Rep Dashboard**: Build team registration and player management.
6.  **Admin Dashboard**: Build approval workflow and viewing.
7.  **Public Site**: Build the showcase page.
8.  **Refinement**: Animations, Polish.
