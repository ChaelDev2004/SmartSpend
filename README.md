# Database Documentation

**Project:** SmartSpend

**Source of truth:** Laravel migrations in `database/migrations/` and Eloquent models in `app/Models/`
**Database engine (configured):** MySQL (`config/database.php` → `DB_CONNECTION`, default `mysql`)
**Character set (MySQL connection default):** `utf8mb4` / `utf8mb4_unicode_ci`

---

## Contents

1. [Overview](#overview)
2. [Database Flow](#database-flow)
3. [Database Tables](#database-tables) (Tables G.1–G.41)
4. [Relationships](#relationships)
5. [Important Database Fields](#important-database-fields)
6. [Database Flow Summary](#database-flow-summary)
7. [Configuration Reference](#configuration-reference)
8. [Table Inventory](#table-inventory-41)

---

## Overview

This README documents the **current** database structure and relationships of the SmartSpend application as implemented in the project codebase.

It describes:

- Tables defined by existing migrations
- Columns, nullability, defaults, and uniqueness as declared in those migrations
- Foreign keys declared with `foreignId()->constrained()` (or equivalent)
- Relationships declared in Eloquent models that map to those tables

This document does **not** redesign the schema. Separate Student / Teacher / Administrator tables are **not** used. Role-based users share a single `users` table distinguished by the `role` column.

---

## Database Flow

SmartSpend centers on the **`users`** table. Role values stored on `users.role` include: `admin`, `cbma_student`, `instructor_admin`, `super_admin`, `guest`, `working`, `non_working`, `franchising_admin`, and `sub_admin`.

From `users`, the main data flows are:

1. **Classroom learning** — An instructor (`users`) owns `class_rooms`. Students enroll through `class_student`. Classes have `activities`; students submit work in `activity_submissions`.
2. **Content & franchise media** — Users create `contents` (pending/approved/rejected). Engagement uses `content_views`, `saved_contents`, `content_likes`, and `content_comments`.
3. **Events** — Users create `events`. Registration/engagement uses `event_attendees`, `event_user`, `attendees`, `event_likes`, and `event_comments`.
4. **Documents** — Users upload `documents`. Usage is logged in `document_views` and `document_downloads`; engagement uses `document_likes` and `document_comments`.
5. **Instructor attendance** — Staff scan instructor QR codes into `attendances` (`instructor_id`, `scanned_by`).
6. **Messaging** — Direct/group chat via `messages` / `chat_groups` / `chat_group_members`, and conversation chat via `chat_conversations` / `chat_participants` / `chat_messages`.
7. **Franchise applications** — Guests/applicants store applications in `franchise_applications`.
8. **Supporting data** — `profiles`, `instructor_profiles`, `faqs`, `announcements`, `categories`, `expenses`, `archive_settings`, `notifications`, and `activity_log`.

---

## Database Tables

> **Type notes:** Lengths below follow Laravel/MySQL conventions for the migration helpers used (`id` / `foreignId` → `BIGINT UNSIGNED`; bare `string` → `VARCHAR(255)` unless a length is specified in the migration).

### Table G.1. Users Table Fields (`users`)

| Fields            | Data Type (Length) | Description |
|-------------------|--------------------|--------------|
| id                | BIGINT UNSIGNED    | Primary key. |
| created_by        | BIGINT UNSIGNED    | Nullable. FK → `users.id` (`nullOnDelete`). Creator of this account when set. |
| name              | VARCHAR (255)      | Display name of the user. |
| email             | VARCHAR (255)      | Login email; unique. |
| profile_image     | VARCHAR (255)      | Nullable. Path to profile image. |
| student_id        | VARCHAR (255)      | Nullable; unique. Student identifier when used. |
| email_verified_at | TIMESTAMP          | Nullable. Email verification timestamp. |
| password          | VARCHAR (255)      | Hashed password. |
| role              | ENUM               | User role (`admin`, `cbma_student`, `instructor_admin`, `super_admin`, `guest`, `working`, `non_working`, `franchising_admin`, `sub_admin`). Default: `guest`. |
| qr_token          | VARCHAR (255)      | Nullable. Token used for instructor attendance QR. |
| is_active         | TINYINT (1)        | Active flag. Default: `1` (true). |
| archived_at       | TIMESTAMP          | Nullable. When the account was archived. |
| archived_by       | BIGINT UNSIGNED    | Nullable. FK → `users.id` (`nullOnDelete`). Who archived the account. |
| status            | VARCHAR (255)      | Account status string. Default: `active`. |
| qr_code_path      | VARCHAR (255)      | Nullable. Path to generated QR image file. |
| phone             | VARCHAR (255)      | Nullable. Phone number. |
| remember_token    | VARCHAR (100)      | Nullable. Laravel “remember me” token. |
| last_login_at     | TIMESTAMP          | Nullable. Last successful login time. |
| created_at        | TIMESTAMP          | Nullable. Record creation time. |
| updated_at        | TIMESTAMP          | Nullable. Record update time. |

---

### Table G.2. Password Resets Table Fields (`password_resets`)

| Fields     | Data Type (Length) | Description |
|------------|--------------------|--------------|
| email      | VARCHAR (255)      | Account email requesting reset (indexed). |
| token      | VARCHAR (255)      | Password reset token. |
| created_at | TIMESTAMP          | Nullable. When the token was created. |

---

### Table G.3. Failed Jobs Table Fields (`failed_jobs`)

| Fields     | Data Type (Length) | Description |
|------------|--------------------|--------------|
| id         | BIGINT UNSIGNED    | Primary key. |
| uuid       | VARCHAR (255)      | Unique job UUID. |
| connection | TEXT               | Queue connection name. |
| queue      | TEXT               | Queue name. |
| payload    | LONGTEXT           | Serialized job payload. |
| exception  | LONGTEXT           | Exception details. |
| failed_at  | TIMESTAMP          | Failure time (default: current timestamp). |

---

### Table G.4. Personal Access Tokens Table Fields (`personal_access_tokens`)

| Fields         | Data Type (Length) | Description |
|----------------|--------------------|--------------|
| id             | BIGINT UNSIGNED    | Primary key. |
| tokenable_type | VARCHAR (255)      | Morph type (e.g. user model class). |
| tokenable_id   | BIGINT UNSIGNED    | Morph id of the token owner. |
| name           | VARCHAR (255)      | Token name. |
| token          | VARCHAR (64)       | Unique hashed token value. |
| abilities      | TEXT               | Nullable. Token abilities JSON/text. |
| expires_at     | TIMESTAMP          | Nullable. Expiration time. |
| last_used_at   | TIMESTAMP          | Nullable. Last use time. |
| created_at     | TIMESTAMP          | Nullable. |
| updated_at     | TIMESTAMP          | Nullable. |

---

### Table G.5. Class Rooms Table Fields (`class_rooms`)

| Fields        | Data Type (Length) | Description |
|---------------|--------------------|--------------|
| id            | BIGINT UNSIGNED    | Primary key. |
| instructor_id | BIGINT UNSIGNED    | FK → `users.id` (cascade on delete). Class instructor. |
| name          | VARCHAR (255)      | Class name. |
| description   | TEXT               | Nullable. Class description. |
| subject       | VARCHAR (255)      | Nullable. Subject label. |
| schedule      | VARCHAR (255)      | Nullable. Free-text schedule label. |
| room          | VARCHAR (255)      | Nullable. Room label. |
| image_path    | VARCHAR (255)      | Nullable. Class image path. |
| join_code     | VARCHAR (255)      | Unique join code for enrollment. |
| qr_code_path  | VARCHAR (255)      | Nullable. Path to class join QR image. |
| created_at    | TIMESTAMP          | Nullable. |
| updated_at    | TIMESTAMP          | Nullable. |

---

### Table G.6. Class Student Pivot Table Fields (`class_student`)

| Fields        | Data Type (Length) | Description |
|---------------|--------------------|--------------|
| id            | BIGINT UNSIGNED    | Primary key. |
| class_room_id | BIGINT UNSIGNED    | FK → `class_rooms.id` (cascade). |
| student_id    | BIGINT UNSIGNED    | FK → `users.id` (cascade). Enrolled student. |
| created_at    | TIMESTAMP          | Nullable. |
| updated_at    | TIMESTAMP          | Nullable. |

---

### Table G.7. Activities Table Fields (`activities`)

| Fields      | Data Type (Length) | Description |
|-------------|--------------------|--------------|
| id          | BIGINT UNSIGNED    | Primary key. |
| class_id    | BIGINT UNSIGNED    | FK → `class_rooms.id` (cascade on delete). Owning class. |
| title       | VARCHAR (255)      | Activity title. |
| description | TEXT               | Nullable. Activity details. |
| points      | INT                | Nullable. Maximum points. Default: `0`. |
| due_date    | DATE               | Nullable. Due date. |
| attachments | JSON               | Nullable. Attachment metadata. |
| created_at  | TIMESTAMP          | Nullable. |
| updated_at  | TIMESTAMP          | Nullable. |

---

### Table G.8. Activity Submissions Table Fields (`activity_submissions`)

| Fields              | Data Type (Length) | Description |
|---------------------|--------------------|--------------|
| id                  | BIGINT UNSIGNED    | Primary key. |
| activity_id         | BIGINT UNSIGNED    | FK → `activities.id` (cascade). |
| user_id             | BIGINT UNSIGNED    | FK → `users.id` (cascade). Submitting student. |
| comment             | TEXT               | Nullable. Student comment. |
| file_path           | VARCHAR (255)      | Nullable. Primary submitted file path. |
| original_filename   | VARCHAR (255)      | Nullable. Original upload name. |
| file_type           | VARCHAR (255)      | Nullable. MIME/type label. |
| file_size           | DECIMAL (10,2)     | Nullable. File size. |
| image_path          | VARCHAR (255)      | Nullable. Image submission path. |
| attachments         | JSON               | Nullable. Extra attachments. |
| status              | VARCHAR (255)      | Submission status. Default: `submitted`. |
| instructor_feedback | TEXT               | Nullable. Feedback text. |
| score               | DECIMAL (5,2)      | Nullable. Assigned score. |
| submitted_at        | TIMESTAMP          | Nullable. Submission time. |
| graded_at           | TIMESTAMP          | Nullable. Grading time. |
| created_at          | TIMESTAMP          | Nullable. |
| updated_at          | TIMESTAMP          | Nullable. |

**Indexes (from migration):** unique (`activity_id`, `user_id`); indexes on `status`, `created_at`, (`activity_id`, `status`), (`user_id`, `activity_id`).

---

### Table G.9. Contents Table Fields (`contents`)

| Fields           | Data Type (Length)                     | Description |
|------------------|----------------------------------------|--------------|
| id               | BIGINT UNSIGNED                        | Primary key. |
| title            | VARCHAR (255)                          | Nullable. Content title. |
| body             | TEXT                                   | Nullable. Body/HTML/text. |
| type             | ENUM (`text`,`image`,`video`,`pdf`)    | Content type. Default: `text`. |
| file_path        | VARCHAR (255)                          | Nullable. Stored file path. |
| file_type        | VARCHAR (255)                          | Nullable. File type label. |
| video_url        | VARCHAR (255)                          | Nullable. External video URL. |
| status           | ENUM (`pending`,`approved`,`rejected`) | Moderation status. Default: `pending`. |
| view_count       | INT UNSIGNED                           | View counter. Default: `0`. |
| approved_by      | BIGINT UNSIGNED                        | Nullable. FK → `users.id` (set null). |
| approved_at      | TIMESTAMP                              | Nullable. |
| rejected_by      | BIGINT UNSIGNED                        | Nullable. FK → `users.id` (set null). |
| rejected_at      | TIMESTAMP                              | Nullable. |
| rejection_reason | TEXT                                   | Nullable. |
| remarks          | TEXT                                   | Nullable. |
| created_by       | BIGINT UNSIGNED                        | FK → `users.id` (cascade on delete). Author. |
| category         | VARCHAR (255)                          | Category string. Default: `general`. |
| created_at       | TIMESTAMP                              | Nullable. |
| updated_at       | TIMESTAMP                              | Nullable. |

---

### Table G.10. Content Views Table Fields (`content_views`)

| Fields     | Data Type (Length) | Description |
|------------|--------------------|--------------|
| id         | BIGINT UNSIGNED    | Primary key. |
| user_id    | BIGINT UNSIGNED    | FK → `users.id` (cascade). |
| content_id | BIGINT UNSIGNED    | FK → `contents.id` (cascade). |
| viewed_at  | TIMESTAMP          | View timestamp. |
| count      | INT UNSIGNED       | View count for the pair. Default: `1`. |
| created_at | TIMESTAMP          | Nullable. |
| updated_at | TIMESTAMP          | Nullable. |

**Indexes:** unique (`user_id`, `content_id`); index (`content_id`, `viewed_at`).

---

### Table G.11. Saved Contents Table Fields (`saved_contents`)

| Fields     | Data Type (Length) | Description |
|------------|--------------------|--------------|
| id         | BIGINT UNSIGNED    | Primary key. |
| user_id    | BIGINT UNSIGNED    | FK → `users.id` (cascade). |
| content_id | BIGINT UNSIGNED    | FK → `contents.id` (cascade). |
| saved_at   | TIMESTAMP          | When saved. |
| created_at | TIMESTAMP          | Nullable. |
| updated_at | TIMESTAMP          | Nullable. |

**Indexes:** unique (`user_id`, `content_id`).

---

### Table G.12. Content Likes Table Fields (`content_likes`)

| Fields     | Data Type (Length) | Description |
|------------|--------------------|--------------|
| id         | BIGINT UNSIGNED    | Primary key. |
| content_id | BIGINT UNSIGNED    | FK → `contents.id` (cascade on delete). |
| user_id    | BIGINT UNSIGNED    | FK → `users.id` (cascade on delete). |
| created_at | TIMESTAMP          | Nullable. |
| updated_at | TIMESTAMP          | Nullable. |

**Indexes:** unique (`content_id`, `user_id`).

---

### Table G.13. Content Comments Table Fields (`content_comments`)

| Fields     | Data Type (Length) | Description |
|------------|--------------------|--------------|
| id         | BIGINT UNSIGNED    | Primary key. |
| content_id | BIGINT UNSIGNED    | FK → `contents.id` (cascade on delete). |
| user_id    | BIGINT UNSIGNED    | FK → `users.id` (cascade on delete). |
| body       | TEXT               | Comment text. |
| created_at | TIMESTAMP          | Nullable. |
| updated_at | TIMESTAMP          | Nullable. |

**Indexes:** index (`content_id`, `created_at`).

---

### Table G.14. Events Table Fields (`events`)

| Fields        | Data Type (Length)          | Description |
|---------------|-----------------------------|--------------|
| id            | BIGINT UNSIGNED             | Primary key. |
| title         | VARCHAR (255)               | Event title. |
| description   | TEXT                        | Event description. |
| image         | VARCHAR (255)               | Nullable. Event image path. |
| event_date    | DATE                        | Event date. |
| location      | VARCHAR (255)               | Nullable. Location. |
| status        | ENUM (`pending`,`approved`) | Approval status. Default: `pending`. |
| created_by    | BIGINT UNSIGNED             | FK → `users.id` (cascade on delete). |
| cancelled_at  | TIMESTAMP                   | Nullable. Cancellation time. |
| cancelled_by  | BIGINT UNSIGNED             | Nullable. FK → `users.id` (set null). |
| cancel_reason | TEXT                        | Nullable. |
| created_at    | TIMESTAMP                   | Nullable. |
| updated_at    | TIMESTAMP                   | Nullable. |

---

### Table G.15. Event Attendees Table Fields (`event_attendees`)

| Fields        | Data Type (Length)                                            | Description |
|---------------|---------------------------------------------------------------|--------------|
| id            | BIGINT UNSIGNED                                               | Primary key. |
| user_id       | BIGINT UNSIGNED                                               | FK → `users.id` (cascade). |
| event_id      | BIGINT UNSIGNED                                               | FK → `events.id` (cascade). |
| registered_at | TIMESTAMP                                                     | Registration time. |
| status        | ENUM (`pending`,`confirmed`,`cancelled`,`attended`,`no_show`) | Attendance status. Default: `confirmed`. |
| notes         | TEXT                                                          | Nullable. |
| created_at    | TIMESTAMP                                                     | Nullable. |
| updated_at    | TIMESTAMP                                                     | Nullable. |

**Indexes:** unique (`user_id`, `event_id`).

---

### Table G.16. Attendees Table Fields (`attendees`)

| Fields        | Data Type (Length) | Description |
|---------------|--------------------|--------------|
| id            | BIGINT UNSIGNED    | Primary key. |
| event_id      | BIGINT UNSIGNED    | FK → `events.id` (cascade). |
| user_id       | BIGINT UNSIGNED    | Nullable. FK → `users.id` (set null). |
| name          | VARCHAR (255)      | Attendee name. |
| email         | VARCHAR (255)      | Attendee email. |
| phone         | VARCHAR (255)      | Nullable. |
| status        | VARCHAR (255)      | Status string. Default: `confirmed`. |
| checked_in_at | TIMESTAMP          | Nullable. |
| created_at    | TIMESTAMP          | Nullable. |
| updated_at    | TIMESTAMP          | Nullable. |

**Indexes:** unique (`event_id`, `email`).

---

### Table G.17. Event User Pivot Table Fields (`event_user`)

| Fields        | Data Type (Length) | Description |
|---------------|--------------------|--------------|
| id            | BIGINT UNSIGNED    | Primary key. |
| event_id      | BIGINT UNSIGNED    | FK → `events.id` (cascade). |
| user_id       | BIGINT UNSIGNED    | FK → `users.id` (cascade). |
| registered_at | TIMESTAMP          | Nullable. |
| status        | VARCHAR (255)      | Default: `confirmed`. |
| checked_in_at | TIMESTAMP          | Nullable. |
| created_at    | TIMESTAMP          | Nullable. |
| updated_at    | TIMESTAMP          | Nullable. |

**Indexes:** unique (`event_id`, `user_id`).

---

### Table G.18. Event Likes Table Fields (`event_likes`)

| Fields     | Data Type (Length) | Description |
|------------|--------------------|--------------|
| id         | BIGINT UNSIGNED    | Primary key. |
| event_id   | BIGINT UNSIGNED    | FK → `events.id` (cascade on delete). |
| user_id    | BIGINT UNSIGNED    | FK → `users.id` (cascade on delete). |
| created_at | TIMESTAMP          | Nullable. |
| updated_at | TIMESTAMP          | Nullable. |

**Indexes:** unique (`event_id`, `user_id`).

---

### Table G.19. Event Comments Table Fields (`event_comments`)

| Fields     | Data Type (Length) | Description |
|------------|--------------------|--------------|
| id         | BIGINT UNSIGNED    | Primary key. |
| event_id   | BIGINT UNSIGNED    | FK → `events.id` (cascade on delete). |
| user_id    | BIGINT UNSIGNED    | FK → `users.id` (cascade on delete). |
| body       | TEXT               | Comment body. |
| created_at | TIMESTAMP          | Nullable. |
| updated_at | TIMESTAMP          | Nullable. |

**Indexes:** index (`event_id`, `created_at`).

---

### Table G.20. Documents Table Fields (`documents`)

| Fields         | Data Type (Length) | Description |
|----------------|--------------------|--------------|
| id             | BIGINT UNSIGNED    | Primary key. |
| title          | VARCHAR (255)      | Document title. |
| description    | TEXT               | Nullable. |
| file_path      | VARCHAR (255)      | Storage path. |
| file_name      | VARCHAR (255)      | Original/file name. |
| file_type      | VARCHAR (255)      | File type. |
| file_size      | BIGINT UNSIGNED    | Size in bytes. |
| category       | VARCHAR (255)      | Nullable. |
| viewable_by    | JSON               | Nullable. Roles allowed to view. |
| password       | VARCHAR (255)      | Nullable. Optional access password. |
| is_published   | TINYINT (1)        | Default: `1`. |
| is_featured    | TINYINT (1)        | Default: `0`. |
| requires_login | TINYINT (1)        | Default: `0`. |
| expires_at     | TIMESTAMP          | Nullable. |
| download_count | INT                | Default: `0`. |
| view_count     | INT                | Default: `0`. |
| uploaded_by    | BIGINT UNSIGNED    | FK → `users.id` (cascade). |
| created_at     | TIMESTAMP          | Nullable. |
| updated_at     | TIMESTAMP          | Nullable. |
| deleted_at     | TIMESTAMP          | Nullable. Soft delete. |

---

### Table G.21. Document Views Table Fields (`document_views`)

| Fields      | Data Type (Length) | Description |
|-------------|--------------------|--------------|
| id          | BIGINT UNSIGNED    | Primary key. |
| document_id | BIGINT UNSIGNED    | FK → `documents.id` (cascade). |
| user_id     | BIGINT UNSIGNED    | Nullable. FK → `users.id` (set null). |
| ip_address  | VARCHAR (45)       | Nullable. |
| user_agent  | TEXT               | Nullable. |
| country     | VARCHAR (255)      | Nullable. |
| city        | VARCHAR (255)      | Nullable. |
| device_type | VARCHAR (255)      | Nullable. |
| browser     | VARCHAR (255)      | Nullable. |
| platform    | VARCHAR (255)      | Nullable. |
| referrer    | VARCHAR (255)      | Nullable. |
| viewed_at   | TIMESTAMP          | Default: current timestamp. |
| created_at  | TIMESTAMP          | Nullable. |
| updated_at  | TIMESTAMP          | Nullable. |

**Indexes:** (`document_id`, `user_id`); `viewed_at`.

---

### Table G.22. Document Downloads Table Fields (`document_downloads`)

| Fields        | Data Type (Length) | Description |
|---------------|--------------------|--------------|
| id            | BIGINT UNSIGNED    | Primary key. |
| document_id   | BIGINT UNSIGNED    | FK → `documents.id` (cascade). |
| user_id       | BIGINT UNSIGNED    | Nullable. FK → `users.id` (set null). |
| ip_address    | VARCHAR (45)       | Nullable. |
| user_agent    | TEXT               | Nullable. |
| downloaded_at | TIMESTAMP          | Default: current timestamp. |
| created_at    | TIMESTAMP          | Nullable. |
| updated_at    | TIMESTAMP          | Nullable. |

**Indexes:** (`document_id`, `user_id`); `downloaded_at`.

---

### Table G.23. Document Likes Table Fields (`document_likes`)

| Fields      | Data Type (Length) | Description |
|-------------|--------------------|--------------|
| id          | BIGINT UNSIGNED    | Primary key. |
| document_id | BIGINT UNSIGNED    | FK → `documents.id` (cascade on delete). |
| user_id     | BIGINT UNSIGNED    | FK → `users.id` (cascade on delete). |
| created_at  | TIMESTAMP          | Nullable. |
| updated_at  | TIMESTAMP          | Nullable. |

**Indexes:** unique (`document_id`, `user_id`).

---

### Table G.24. Document Comments Table Fields (`document_comments`)

| Fields      | Data Type (Length) | Description |
|-------------|--------------------|--------------|
| id          | BIGINT UNSIGNED    | Primary key. |
| document_id | BIGINT UNSIGNED    | FK → `documents.id` (cascade on delete). |
| user_id     | BIGINT UNSIGNED    | FK → `users.id` (cascade on delete). |
| body        | TEXT               | Comment body. |
| created_at  | TIMESTAMP          | Nullable. |
| updated_at  | TIMESTAMP          | Nullable. |

**Indexes:** index (`document_id`, `created_at`).

---

### Table G.25. Profiles Table Fields (`profiles`)

| Fields     | Data Type (Length) | Description |
|------------|--------------------|--------------|
| id         | BIGINT UNSIGNED    | Primary key. |
| user_id    | BIGINT UNSIGNED    | FK → `users.id` (cascade). |
| phone      | VARCHAR (255)      | Nullable. |
| bio        | TEXT               | Nullable. |
| address    | VARCHAR (255)      | Nullable. |
| birthdate  | DATE               | Nullable. |
| created_at | TIMESTAMP          | Nullable. |
| updated_at | TIMESTAMP          | Nullable. |

---

### Table G.26. Instructor Profiles Table Fields (`instructor_profiles`)

| Fields         | Data Type (Length) | Description |
|----------------|--------------------|--------------|
| id             | BIGINT UNSIGNED    | Primary key. |
| user_id        | BIGINT UNSIGNED    | FK → `users.id` (cascade). |
| department     | VARCHAR (255)      | Nullable. |
| employee_id    | VARCHAR (255)      | Nullable. |
| specialization | VARCHAR (255)      | Nullable. |
| phone          | VARCHAR (255)      | Nullable. |
| bio            | VARCHAR (300)      | Nullable. |
| city           | VARCHAR (255)      | Nullable. |
| province       | VARCHAR (255)      | Nullable. |
| created_at     | TIMESTAMP          | Nullable. |
| updated_at     | TIMESTAMP          | Nullable. |

---

### Table G.27. Archive Settings Table Fields (`archive_settings`)

| Fields           | Data Type (Length) | Description |
|------------------|--------------------|--------------|
| id               | BIGINT UNSIGNED    | Primary key. |
| purge_after_days | INT UNSIGNED       | Days before archived users are purged. Default: `30`. |
| updated_by       | BIGINT UNSIGNED    | Nullable. FK → `users.id` (`nullOnDelete`). |
| created_at       | TIMESTAMP          | Nullable. |
| updated_at       | TIMESTAMP          | Nullable. |

---

### Table G.28. FAQs Table Fields (`faqs`)

| Fields     | Data Type (Length) | Description |
|------------|--------------------|--------------|
| id         | BIGINT UNSIGNED    | Primary key. |
| question   | VARCHAR (255)      | FAQ question. |
| answer     | TEXT               | FAQ answer. |
| order      | INT                | Display order. Default: `0`. |
| is_active  | TINYINT (1)        | Default: `1`. |
| category   | VARCHAR (255)      | Nullable. |
| created_by | BIGINT UNSIGNED    | Nullable. FK → `users.id` (set null). |
| created_at | TIMESTAMP          | Nullable. |
| updated_at | TIMESTAMP          | Nullable. |

---

### Table G.29. Announcements Table Fields (`announcements`)

| Fields          | Data Type (Length)                                        | Description |
|-----------------|-----------------------------------------------------------|--------------|
| id              | BIGINT UNSIGNED                                           | Primary key. |
| title           | VARCHAR (255)                                             | Announcement title. |
| content         | TEXT                                                      | Announcement body. |
| type            | ENUM (`info`,`warning`,`success`,`danger`)                | Style/type. Default: `info`. |
| target_audience | ENUM (`all`,`working`,`cbma_student`,`guest`,`sub_admin`) | Audience. Default: `all`. |
| is_active       | TINYINT (1)                                               | Default: `1`. |
| is_pinned       | TINYINT (1)                                               | Default: `0`. |
| start_date      | DATETIME                                                  | Nullable. |
| end_date        | DATETIME                                                  | Nullable. |
| created_by      | BIGINT UNSIGNED                                           | Nullable. FK → `users.id` (set null). |
| created_at      | TIMESTAMP                                                 | Nullable. |
| updated_at      | TIMESTAMP                                                 | Nullable. |

---

### Table G.30. Franchise Applications Table Fields (`franchise_applications`)

| Fields                   | Data Type (Length)                                                         | Description |
|--------------------------|----------------------------------------------------------------------------|--------------|
| id                       | BIGINT UNSIGNED                                                            | Primary key. |
| user_id                  | BIGINT UNSIGNED                                                            | FK → `users.id` (cascade). Applicant. |
| full_name                | VARCHAR (255)                                                              | Applicant full name. |
| email                    | VARCHAR (255)                                                              | Applicant email. |
| phone                    | VARCHAR (255)                                                              | Applicant phone. |
| address                  | TEXT                                                                       | Address. |
| occupation               | VARCHAR (255)                                                              | Occupation. |
| employment_status        | ENUM (`employed`,`self_employed`,`business_owner`)                         | Employment status. |
| current_employer         | VARCHAR (255)                                                              | Nullable. |
| current_position         | VARCHAR (255)                                                              | Nullable. |
| years_of_experience      | INT                                                                        | Nullable. |
| monthly_income           | DECIMAL (10,2)                                                             | Nullable. |
| investment_capacity      | DECIMAL (10,2)                                                             | Nullable. |
| business_name            | VARCHAR (255)                                                              | Business name. |
| business_type            | ENUM (`new`,`existing`)                                                    | Default: `new`. |
| preferred_franchise_name | VARCHAR (255)                                                              | Preferred franchise name. |
| preferred_locations      | TEXT                                                                       | Preferred locations. |
| additional_locations     | TEXT                                                                       | Nullable. |
| franchise_type           | ENUM (`food`,`retail`,`service`,`education`,`other`)                       | Franchise type. |
| other_franchise_type     | TEXT                                                                       | Nullable. |
| meeting_type             | ENUM (`f2f`,`online`)                                                      | Meeting preference. |
| availability_schedule    | TEXT                                                                       | Availability text. |
| additional_notes         | TEXT                                                                       | Nullable. |
| documents                | JSON                                                                       | Nullable. Uploaded document metadata. |
| status                   | ENUM (`pending`,`under_review`,`approved`,`rejected`,`more_info_required`) | Default: `pending`. |
| admin_notes              | TEXT                                                                       | Nullable. |
| reviewed_by              | BIGINT UNSIGNED                                                            | Nullable. FK → `users.id`. |
| reviewed_at              | TIMESTAMP                                                                  | Nullable. |
| approved_at              | TIMESTAMP                                                                  | Nullable. |
| rejected_at              | TIMESTAMP                                                                  | Nullable. |
| created_at               | TIMESTAMP                                                                  | Nullable. |
| updated_at               | TIMESTAMP                                                                  | Nullable. |

---

### Table G.31. Categories Table Fields (`categories`)

| Fields      | Data Type (Length) | Description |
|-------------|--------------------|--------------|
| id          | BIGINT UNSIGNED    | Primary key. |
| name        | VARCHAR (255)      | Category name. |
| slug        | VARCHAR (255)      | Unique slug. |
| description | TEXT               | Nullable. |
| parent_id   | BIGINT UNSIGNED    | Nullable. FK → `categories.id` (set null). Self-reference. |
| order       | INT                | Default: `0`. |
| type        | VARCHAR (255)      | Default: `content`. |
| is_active   | TINYINT (1)        | Default: `1`. |
| created_at  | TIMESTAMP          | Nullable. |
| updated_at  | TIMESTAMP          | Nullable. |

---

### Table G.32. Expenses Table Fields (`expenses`)

| Fields           | Data Type (Length)        | Description |
|------------------|---------------------------|--------------|
| id               | BIGINT UNSIGNED           | Primary key. |
| user_id          | BIGINT UNSIGNED           | FK → `users.id` (cascade). |
| type             | ENUM (`expense`,`income`) | Transaction type. |
| amount           | DECIMAL (12,2)            | Amount. |
| category         | VARCHAR (255)             | Category label. |
| notes            | TEXT                      | Nullable. |
| transaction_date | TIMESTAMP                 | Transaction date/time. |
| created_at       | TIMESTAMP                 | Nullable. |
| updated_at       | TIMESTAMP                 | Nullable. |
| deleted_at       | TIMESTAMP                 | Nullable. Soft delete. |

**Indexes:** (`user_id`, `type`); (`user_id`, `transaction_date`).

---

### Table G.33. Attendances Table Fields (`attendances`)

| Fields        | Data Type (Length) | Description |
|---------------|--------------------|--------------|
| id            | BIGINT UNSIGNED    | Primary key. |
| instructor_id | BIGINT UNSIGNED    | Nullable. FK → `users.id` (`nullOnDelete`). Instructor checked in. |
| scanned_by    | BIGINT UNSIGNED    | Nullable. FK → `users.id` (`nullOnDelete`). Scanner/admin. |
| date          | DATE               | Nullable. Attendance date. |
| time          | TIME               | Nullable. Check-in time. |
| token_used    | VARCHAR (255)      | Nullable. QR token used. |
| created_at    | TIMESTAMP          | Nullable. |
| updated_at    | TIMESTAMP          | Nullable. |

---

### Table G.34. Notifications Table Fields (`notifications`)

| Fields          | Data Type (Length) | Description |
|-----------------|--------------------|--------------|
| id              | CHAR (36) / UUID   | Primary key (UUID). |
| type            | VARCHAR (255)      | Notification type key/class. |
| notifiable_type | VARCHAR (255)      | Morph type. |
| notifiable_id   | BIGINT UNSIGNED    | Morph id. |
| data            | TEXT               | Payload data. |
| read_at         | TIMESTAMP          | Nullable. |
| created_at      | TIMESTAMP          | Nullable. |
| updated_at      | TIMESTAMP          | Nullable. |

**Indexes:** morph index on (`notifiable_type`, `notifiable_id`).

---

### Table G.35. Activity Log Table Fields (`activity_log`)

| Fields       | Data Type (Length) | Description |
|--------------|--------------------|--------------|
| id           | BIGINT UNSIGNED    | Primary key. |
| log_name     | VARCHAR (255)      | Nullable. Log channel/name. |
| description  | TEXT               | Log description. |
| subject_type | VARCHAR (255)      | Nullable. Morph subject type. |
| subject_id   | BIGINT UNSIGNED    | Nullable. Morph subject id. |
| event        | VARCHAR (255)      | Nullable. Event name. |
| causer_type  | VARCHAR (255)      | Nullable. Morph causer type. |
| causer_id    | BIGINT UNSIGNED    | Nullable. Morph causer id. |
| properties   | JSON               | Nullable. Extra properties. |
| batch_uuid   | CHAR (36) / UUID   | Nullable. Batch id. |
| created_at   | TIMESTAMP          | Nullable. |
| updated_at   | TIMESTAMP          | Nullable. |

---

### Table G.36. Chat Groups Table Fields (`chat_groups`)

| Fields        | Data Type (Length) | Description |
|---------------|--------------------|--------------|
| id            | BIGINT UNSIGNED    | Primary key. |
| name          | VARCHAR (255)      | Group name. |
| description   | VARCHAR (255)      | Nullable. |
| allowed_roles | JSON               | Nullable. Roles allowed in the group. |
| created_by    | BIGINT UNSIGNED    | FK → `users.id` (cascade on delete). |
| created_at    | TIMESTAMP          | Nullable. |
| updated_at    | TIMESTAMP          | Nullable. |

---

### Table G.37. Chat Group Members Table Fields (`chat_group_members`)

| Fields        | Data Type (Length) | Description |
|---------------|--------------------|--------------|
| id            | BIGINT UNSIGNED    | Primary key. |
| chat_group_id | BIGINT UNSIGNED    | FK → `chat_groups.id` (renamed from `group_id` in migration). |
| user_id       | BIGINT UNSIGNED    | FK → `users.id`. |
| is_admin      | TINYINT (1)        | Default: `0`. |
| created_at    | TIMESTAMP          | Nullable. |
| updated_at    | TIMESTAMP          | Nullable. |

**Indexes:** unique membership pair (originally unique on `group_id`,`user_id`; column renamed to `chat_group_id`).

---

### Table G.38. Messages Table Fields (`messages`)

| Fields      | Data Type (Length) | Description |
|-------------|--------------------|--------------|
| id          | BIGINT UNSIGNED    | Primary key. |
| sender_id   | BIGINT UNSIGNED    | FK → `users.id`. |
| receiver_id | BIGINT UNSIGNED    | Nullable. FK → `users.id`. Direct recipient. |
| group_id    | BIGINT UNSIGNED    | Nullable. FK → `chat_groups.id`. Group message target. |
| message     | TEXT               | Message body. |
| type        | VARCHAR (255)      | Default: `text`. |
| file_path   | VARCHAR (255)      | Nullable. Attachment path. |
| is_read     | TINYINT (1)        | Default: `0`. |
| read_at     | TIMESTAMP          | Nullable. |
| created_at  | TIMESTAMP          | Nullable. |
| updated_at  | TIMESTAMP          | Nullable. |

---

### Table G.39. Chat Conversations Table Fields (`chat_conversations`)

| Fields        | Data Type (Length)      | Description |
|---------------|-------------------------|--------------|
| id            | BIGINT UNSIGNED         | Primary key. |
| type          | ENUM (`direct`,`group`) | Default: `direct`. |
| name          | VARCHAR (255)           | Nullable. |
| created_by    | BIGINT UNSIGNED         | FK → `users.id` (cascade on delete). |
| allowed_roles | JSON                    | Nullable. |
| created_at    | TIMESTAMP               | Nullable. |
| updated_at    | TIMESTAMP               | Nullable. |

---

### Table G.40. Chat Participants Table Fields (`chat_participants`)

| Fields          | Data Type (Length) | Description |
|-----------------|--------------------|--------------|
| id              | BIGINT UNSIGNED    | Primary key. |
| conversation_id | BIGINT UNSIGNED    | FK → `chat_conversations.id` (cascade on delete). |
| user_id         | BIGINT UNSIGNED    | FK → `users.id` (cascade on delete). |
| created_at      | TIMESTAMP          | Nullable. |
| updated_at      | TIMESTAMP          | Nullable. |

**Indexes:** unique (`conversation_id`, `user_id`).

---

### Table G.41. Chat Messages Table Fields (`chat_messages`)

| Fields          | Data Type (Length) | Description |
|-----------------|--------------------|--------------|
| id              | BIGINT UNSIGNED    | Primary key. |
| conversation_id | BIGINT UNSIGNED    | FK → `chat_conversations.id` (cascade on delete). |
| sender_id       | BIGINT UNSIGNED    | FK → `users.id` (cascade on delete). |
| message         | TEXT               | Message text. |
| is_read         | TINYINT (1)        | Default: `0`. |
| read_at         | TIMESTAMP          | Nullable. |
| created_at      | TIMESTAMP          | Nullable. |
| updated_at      | TIMESTAMP          | Nullable. |

**Indexes:** (`conversation_id`, `is_read`); (`conversation_id`, `sender_id`).

---

## Relationships

Only relationships that exist via migration foreign keys and/or matching Eloquent relations are listed.

### Core user links

`users.created_by` → `users.id`
Relationship type: One-to-Many (self)
Description: Optional creator of a user account.

`users.archived_by` → `users.id`
Relationship type: One-to-Many (self)
Description: Optional archiver of a user account.

`profiles.user_id` → `users.id`
Relationship type: One-to-One
Description: Extended profile for a user (`User::profile`, `Profile::user`).

`instructor_profiles.user_id` → `users.id`
Relationship type: One-to-One
Description: Instructor profile (`User::instructorProfile`).

### Classroom / activities

`class_rooms.instructor_id` → `users.id`
Relationship type: One-to-Many
Description: Instructor owns many classes (`User::taughtClasses` / `instructorClasses`, `ClassRoom::instructor`).

`class_student.class_room_id` → `class_rooms.id`
Relationship type: Many-to-Many
Description: Enrollment pivot linking classes to students.

`class_student.student_id` → `users.id`
Relationship type: Many-to-Many
Description: Student enrollment (`User::classes` / `studentClasses`, `ClassRoom::students`).

`activities.class_id` → `class_rooms.id`
Relationship type: One-to-Many
Description: Class has many activities (`ClassRoom::activities`, `Activity::classRoom`).

`activity_submissions.activity_id` → `activities.id`
Relationship type: One-to-Many
Description: Activity has many submissions (`Activity::submissions`).

`activity_submissions.user_id` → `users.id`
Relationship type: One-to-Many
Description: Student has many submissions (`User::submissions`, `ActivitySubmission::user` / `student`).

### Content

`contents.created_by` → `users.id`
Relationship type: One-to-Many
Description: Author of content (`Content::creator` / `user`, `User::contents`).

`contents.approved_by` → `users.id`
Relationship type: One-to-Many
Description: Approver (`Content::approver`, `User::approvedContents`).

`contents.rejected_by` → `users.id`
Relationship type: One-to-Many
Description: Rejector (`Content::rejector`, `User::rejectedContents`).

`content_views.user_id` → `users.id` / `content_views.content_id` → `contents.id`
Relationship type: Many-to-Many (with pivot fields)
Description: Content views (`Content::views`, `User::viewedContents`).

`saved_contents.user_id` → `users.id` / `saved_contents.content_id` → `contents.id`
Relationship type: Many-to-Many
Description: Saved posts (`Content::savedByUsers`, `User::savedContents`).

`content_likes.content_id` → `contents.id` / `content_likes.user_id` → `users.id`
Relationship type: Many-to-Many
Description: Likes (`Content::likes` / `likedByUsers`, `User::likedContents`).

`content_comments.content_id` → `contents.id`
Relationship type: One-to-Many
Description: Comments on content.

`content_comments.user_id` → `users.id`
Relationship type: One-to-Many
Description: Comment author (`User::contentComments`).

### Events

`events.created_by` → `users.id`
Relationship type: One-to-Many
Description: Event creator (`Event::creator`, `User::events`).

`events.cancelled_by` → `users.id`
Relationship type: One-to-Many
Description: Who cancelled the event.

`event_attendees.user_id` → `users.id` / `event_attendees.event_id` → `events.id`
Relationship type: Many-to-Many
Description: Event registration records.

`event_user.event_id` → `events.id` / `event_user.user_id` → `users.id`
Relationship type: Many-to-Many
Description: Event attendees used by `Event::attendees`.

`attendees.event_id` → `events.id`
Relationship type: One-to-Many
Description: Named/guest attendee rows per event.

`attendees.user_id` → `users.id`
Relationship type: One-to-Many (optional)
Description: Linked user when present.

`event_likes.event_id` → `events.id` / `event_likes.user_id` → `users.id`
Relationship type: Many-to-Many
Description: Event likes (`Event::likes`).

`event_comments.event_id` → `events.id`
Relationship type: One-to-Many
Description: Event comments (`Event::comments`).

`event_comments.user_id` → `users.id`
Relationship type: One-to-Many
Description: Comment author for an event.

### Documents

`documents.uploaded_by` → `users.id`
Relationship type: One-to-Many
Description: Uploader (`Document::uploader`, `User::uploadedDocuments`).

`document_views.document_id` → `documents.id`
Relationship type: One-to-Many
Description: View logs.

`document_views.user_id` → `users.id`
Relationship type: One-to-Many (optional)
Description: Viewer when logged in.

`document_downloads.document_id` → `documents.id`
Relationship type: One-to-Many
Description: Download logs.

`document_downloads.user_id` → `users.id`
Relationship type: One-to-Many (optional)
Description: Downloader when logged in.

`document_likes.document_id` → `documents.id` / `document_likes.user_id` → `users.id`
Relationship type: Many-to-Many
Description: Document likes (`Document::likes`).

`document_comments.document_id` → `documents.id`
Relationship type: One-to-Many
Description: Document comments (`Document::comments`).

`document_comments.user_id` → `users.id`
Relationship type: One-to-Many
Description: Comment author for a document.

### Attendance

`attendances.instructor_id` → `users.id`
Relationship type: One-to-Many
Description: Instructor attendance records (`User::attendances`, `Attendance::instructor`).

`attendances.scanned_by` → `users.id`
Relationship type: One-to-Many
Description: Who scanned the QR (`Attendance::scannedBy`).

### Franchise / FAQ / announcements / expenses / archive

`franchise_applications.user_id` → `users.id`
Relationship type: One-to-Many
Description: Applicant (`FranchiseApplication::user`).

`franchise_applications.reviewed_by` → `users.id`
Relationship type: One-to-Many
Description: Reviewer (`FranchiseApplication::reviewer`).

`faqs.created_by` → `users.id`
Relationship type: One-to-Many (optional)
Description: FAQ author.

`announcements.created_by` → `users.id`
Relationship type: One-to-Many (optional)
Description: Announcement author (`Announcement::creator`).

`expenses.user_id` → `users.id`
Relationship type: One-to-Many
Description: Owner of expense/income rows (`Expense::user`).

`archive_settings.updated_by` → `users.id`
Relationship type: One-to-Many (optional)
Description: Who last updated purge settings.

`categories.parent_id` → `categories.id`
Relationship type: One-to-Many (self)
Description: Nested categories.

### Chat

`chat_groups.created_by` → `users.id`
Relationship type: One-to-Many
Description: Group creator (`ChatGroup::creator`).

`chat_group_members.chat_group_id` → `chat_groups.id`
Relationship type: Many-to-Many
Description: Group membership (`ChatGroup::members`).

`chat_group_members.user_id` → `users.id`
Relationship type: Many-to-Many
Description: Member user.

`messages.sender_id` → `users.id`
Relationship type: One-to-Many
Description: Message sender.

`messages.receiver_id` → `users.id`
Relationship type: One-to-Many (optional)
Description: Direct receiver.

`messages.group_id` → `chat_groups.id`
Relationship type: One-to-Many (optional)
Description: Group target (`ChatGroup::messages`).

`chat_conversations.created_by` → `users.id`
Relationship type: One-to-Many
Description: Conversation creator.

`chat_participants.conversation_id` → `chat_conversations.id` / `chat_participants.user_id` → `users.id`
Relationship type: Many-to-Many
Description: Participants (`ChatConversation::participants`).

`chat_messages.conversation_id` → `chat_conversations.id`
Relationship type: One-to-Many
Description: Messages in a conversation.

`chat_messages.sender_id` → `users.id`
Relationship type: One-to-Many
Description: Message sender.

### Polymorphic

`notifications` → notifiable (`notifiable_type`, `notifiable_id`)
Relationship type: Morph Many
Description: Notifications for users (and potentially other models); `User::notifications`.

`personal_access_tokens` → tokenable (`tokenable_type`, `tokenable_id`)
Relationship type: Morph Many
Description: API tokens for authenticatable models.

`activity_log` → subject / causer (`subject_type`, `subject_id`, `causer_type`, `causer_id`)
Relationship type: Morph (nullable)
Description: Audit log subject and causer.

---

## Important Database Fields

### Primary keys

- Most tables use auto-incrementing `id` (`BIGINT UNSIGNED`).
- `notifications.id` is a **UUID**.
- `password_resets` has **no** primary key in its migration (indexed `email` only).

### Foreign keys (declared in migrations)

Foreign keys are created with `foreignId()->constrained(...)` (and variants such as `nullOnDelete`, `cascadeOnDelete`, `nullOnDelete`). Major targets:

- Almost all domain FKs reference **`users.id`** or peer domain tables (`class_rooms`, `activities`, `contents`, `events`, `documents`, `chat_groups`, `chat_conversations`, `categories`).

### Unique fields (from migrations)

Examples include:

- `users.email`, `users.student_id`
- `class_rooms.join_code`
- `activity_submissions (activity_id, user_id)`
- `content_views (user_id, content_id)`, `saved_contents (user_id, content_id)`, `content_likes (content_id, user_id)`
- `event_attendees (user_id, event_id)`, `event_user (event_id, user_id)`, `attendees (event_id, email)`
- `event_likes`, `document_likes` unique pairs
- `categories.slug`
- `personal_access_tokens.token`, `failed_jobs.uuid`
- `chat_participants (conversation_id, user_id)`

### Nullable / defaults / timestamps

- Nullable columns and defaults are as listed in each table section (from migrations).
- Most application tables include Laravel `created_at` / `updated_at`.
- Soft deletes (`deleted_at`) exist on **`documents`** and **`expenses`**.

---

## Database Flow Summary

```
users
├── instructor → class_rooms → activities → activity_submissions ← students (users)
│                 └── class_student ← students (users)
├── contents → content_views / saved_contents / content_likes / content_comments
├── events → event_attendees / event_user / attendees / event_likes / event_comments
├── documents → document_views / document_downloads / document_likes / document_comments
├── attendances (instructor_id, scanned_by)
├── franchise_applications
├── profiles / instructor_profiles
├── faqs / announcements / expenses / archive_settings
├── notifications (polymorphic notifiable)
├── chat_groups → chat_group_members
│              → messages
└── chat_conversations → chat_participants
                      → chat_messages
```

Classroom path (learning):

```
User (instructor_admin)
    ↓
class_rooms
    ↓
class_student
    ↓
User (cbma_student)
    ↓
activities (per class)
    ↓
activity_submissions
```

Content moderation path:

```
User (author)
    ↓
contents (pending)
    ↓
User (approver / rejector)
    ↓
contents (approved / rejected)
    ↓
content_views / content_likes / content_comments / saved_contents
```

---

## Configuration Reference

| Setting                     | Source                                                  | Current project intent   |
|-----------------------------|---------------------------------------------------------|--------------------------|
| Connection                  | `config/database.php` → `env('DB_CONNECTION', 'mysql')` | MySQL                    |
| Host / port / database name | `.env` (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, …)         | Environment-specific     |
| Migrations path             | `database/migrations/`                                  | Schema definition source |

---

## Table Inventory (41)

| No. | Table name              | Documented as                          |
|-----|-------------------------|----------------------------------------|
| 1   | `users`                 | Table G.1                              |
| 2   | `password_resets`       | Table G.2                              |
| 3   | `failed_jobs`           | Table G.3                              |
| 4   | `personal_access_tokens`| Table G.4                              |
| 5   | `class_rooms`           | Table G.5                              |
| 6   | `class_student`         | Table G.6                              |
| 7   | `activities`            | Table G.7                              |
| 8   | `activity_submissions`  | Table G.8                              |
| 9   | `contents`              | Table G.9                              |
| 10  | `content_views`         | Table G.10                             |
| 11  | `saved_contents`        | Table G.11                             |
| 12  | `content_likes`         | Table G.12                             |
| 13  | `content_comments`      | Table G.13                             |
| 14  | `events`                | Table G.14                             |
| 15  | `event_attendees`       | Table G.15                             |
| 16  | `attendees`             | Table G.16                             |
| 17  | `event_user`            | Table G.17                             |
| 18  | `event_likes`           | Table G.18                             |
| 19  | `event_comments`        | Table G.19                             |
| 20  | `documents`             | Table G.20                             |
| 21  | `document_views`        | Table G.21                             |
| 22  | `document_downloads`    | Table G.22                             |
| 23  | `document_likes`        | Table G.23                             |
| 24  | `document_comments`     | Table G.24                             |
| 25  | `profiles`              | Table G.25                             |
| 26  | `instructor_profiles`   | Table G.26                             |
| 27  | `archive_settings`      | Table G.27                             |
| 28  | `faqs`                  | Table G.28                             |
| 29  | `announcements`         | Table G.29                             |
| 30  | `franchise_applications`| Table G.30                             |
| 31  | `categories`            | Table G.31                             |
| 32  | `expenses`              | Table G.32                             |
| 33  | `attendances`           | Table G.33                             |
| 34  | `notifications`         | Table G.34                             |
| 35  | `activity_log`          | Table G.35                             |
| 36  | `chat_groups`           | Table G.36                             |
| 37  | `chat_group_members`    | Table G.37                             |
| 38  | `messages`              | Table G.38                             |
| 39  | `chat_conversations`    | Table G.39                             |
| 40  | `chat_participants`     | Table G.40                             |
| 41  | `chat_messages`         | Table G.41                             |

---

*End of database documentation. No database objects were created, altered, or deleted while producing this file.*
