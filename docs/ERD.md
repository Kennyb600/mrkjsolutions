# Entity Relationship Diagram (ERD) — MRKJ Solutions

## Visual Diagram

```mermaid
erDiagram
    CLIENTS ||--o{ USERS : "employs"
    CLIENTS ||--o{ TICKETS : "logs"
    USERS ||--o{ TICKETS : "owns"
    USERS ||--o{ ACTIVITY_LOGS : "triggers"
    CATEGORIES ||--o{ TICKETS : "classifies"

    CLIENTS {
        int id PK
        varchar name UK
        datetime created_at
    }

    CATEGORIES {
        int id PK
        varchar name UK
        varchar description
        datetime created_at
    }

    USERS {
        int id PK
        int client_id FK
        varchar name
        varchar email UK
        varchar password_hash
        enum role "user | admin"
        tinyint is_active
        datetime created_at
    }

    TICKETS {
        int id PK
        int user_id FK
        int client_id FK
        int category_id FK
        varchar reference UK
        varchar subject
        enum priority "Low | Medium | High | Critical"
        enum status "Open | In Progress | Resolved | Closed"
        varchar requester_name
        varchar requester_email
        text description
        varchar screenshot
        text resolution_note
        datetime created_at
        datetime updated_at
    }

    ACTIVITY_LOGS {
        int id PK
        int user_id FK
        varchar action
        varchar details
        varchar ip_address
        datetime created_at
    }
```

## Entities & Relationships
- **`clients` (1) -> `users` (N) & `tickets` (N):** Each client company is stored once in `clients` and linked to its users (`users.client_id`) and support tickets (`tickets.client_id`).
- **`categories` (1) -> `tickets` (N):** Issue categories are stored in `categories` (and managed by administrators). Each ticket references a category via `tickets.category_id`.
- **`users` (1) -> `tickets` (N):** Every ticket is owned by the user who submitted it (`tickets.user_id`).
- **`users` (1) -> `activity_logs` (N):** Security, CRUD, and admin actions are recorded in `activity_logs` for auditing.
