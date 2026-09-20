### Table G.1. Users Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the user. |
| created_by | BIGINT (20) UNSIGNED | Foreign key referencing the users table for the account creator. |
| name | VARCHAR (255) | Full name of the user. |
| email | VARCHAR (255) | Unique email address used for logging in. |
| profile_image | VARCHAR (255) | File path of the user's profile image. |
| student_id | VARCHAR (255) | Unique student identification number assigned to CBMA students. |
| email_verified_at | TIMESTAMP | Date and time when the user's email address was verified. |
| password | VARCHAR (255) | Hashed login password. |
| role | ENUM ('admin','cbma_student','instructor_admin','super_admin','guest','working','non_working','franchising_admin','sub_admin') | System role of the user such as student, instructor, or administrator. |
| status | VARCHAR (255) | Current account status such as active or inactive. |
| is_active | BOOLEAN | Indicates whether the user account is currently active. |
| archived_at | TIMESTAMP | Date and time when the user account was archived. |
| archived_by | BIGINT (20) UNSIGNED | Foreign key referencing the users table for the administrator who archived the account. |
| qr_token | VARCHAR (255) | Unique token encoded in the user's attendance QR code. |
| remember_token | VARCHAR (100) | Token used for remembering the user's login session. |
| last_login_at | TIMESTAMP | Date and time of the user's most recent login. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |
| qr_code_path | VARCHAR (255) | File path of the generated QR code image. |
| phone | VARCHAR (255) | Contact phone number of the user. |

### Table G.2. Profiles Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| user_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table. |
| phone | VARCHAR (255) | Contact phone number of the applicant or user. |
| bio | TEXT | Short biography of the user or instructor. |
| address | VARCHAR (255) | Address of the applicant or user. |
| birthdate | DATE | Date of birth of the user. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.3. Instructor Profiles Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| user_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table. |
| department | VARCHAR (255) | Department or academic area assigned to the instructor. |
| employee_id | VARCHAR (255) | Employee identification number of the instructor. |
| specialization | VARCHAR (255) | Area of specialization of the instructor. |
| phone | VARCHAR (255) | Contact phone number of the applicant or user. |
| bio | VARCHAR (300) | Short biography of the user or instructor. |
| city | VARCHAR (255) | Detected city of the viewer. |
| province | VARCHAR (255) | Province where the instructor is located. |
| work_days | LONGTEXT | JSON list of scheduled work days used for attendance expectations. |
| work_start_time | TIME | Scheduled daily start time for instructor attendance. |
| work_end_time | TIME | Scheduled daily end time for instructor attendance. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.4. Password Resets Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| email | VARCHAR (255) | Email address associated with the record. |
| token | VARCHAR (255) | Security token used by the system. |
| created_at | TIMESTAMP | Date and time when the record was created. |

### Table G.5. Personal Access Tokens Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| tokenable_type | VARCHAR (255) | Polymorphic model type that owns the access token. |
| tokenable_id | BIGINT (20) UNSIGNED | Polymorphic identifier of the token owner. |
| name | VARCHAR (255) | Name associated with the record. |
| token | VARCHAR (64) | Security token used by the system. |
| abilities | TEXT | JSON list of abilities granted to the access token. |
| expires_at | TIMESTAMP | Expiration date and time of the record. |
| last_used_at | TIMESTAMP | Date and time when the access token was last used. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.6. Class Rooms Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| instructor_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table for the instructor. |
| name | VARCHAR (255) | Name associated with the record. |
| description | TEXT | Detailed description of the record. |
| subject | VARCHAR (255) | Subject of the class. |
| schedule | VARCHAR (255) | Class schedule description. |
| room | VARCHAR (255) | Room or venue assigned to the class. |
| image_path | VARCHAR (255) | Storage path of the related image file. |
| join_code | VARCHAR (255) | Unique code used by students to join the class. |
| qr_code_path | VARCHAR (255) | File path of the class QR code image. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.7. Class Student Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| class_room_id | BIGINT (20) UNSIGNED | Foreign key referencing the class_rooms table. |
| student_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table for the enrolled student. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.8. Activities Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| class_id | BIGINT (20) UNSIGNED | Foreign key referencing the class_rooms table. |
| title | VARCHAR (255) | Title of the record. |
| description | TEXT | Detailed description of the record. |
| points | INT (11) | Maximum points assigned to the activity. |
| due_date | DATE | Due date of the activity. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |
| attachments | LONGTEXT | JSON list of attached files. |

### Table G.9. Activity Submissions Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| activity_id | BIGINT (20) UNSIGNED | Foreign key referencing the activities table. |
| user_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table. |
| comment | TEXT | Optional comment submitted with the activity. |
| file_path | VARCHAR (255) | Storage path of the uploaded file. |
| original_filename | VARCHAR (255) | Original filename of the uploaded submission file. |
| file_type | VARCHAR (255) | MIME type or format of the uploaded file. |
| file_size | DECIMAL (10,2) | Size of the uploaded file. |
| image_path | VARCHAR (255) | Storage path of the related image file. |
| attachments | LONGTEXT | JSON list of attached files. |
| status | VARCHAR (255) | Current status of the record. |
| instructor_feedback | TEXT | Feedback provided by the instructor after grading. |
| score | DECIMAL (5,2) | Grade score assigned to the submission. |
| submitted_at | TIMESTAMP | Date and time when the submission was made. |
| graded_at | TIMESTAMP | Date and time when the submission was graded. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.10. Attendances Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |
| instructor_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table for the instructor. |
| scanned_by | BIGINT (20) UNSIGNED | Foreign key referencing the users table for the staff member who scanned the QR code. |
| date | DATE | Date of the attendance record. |
| time | TIME | Time of the attendance scan. |
| token_used | VARCHAR (255) | QR token value used during the attendance scan. |

### Table G.11. Contents Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| title | VARCHAR (255) | Title of the record. |
| body | TEXT | Main text body of the record. |
| type | ENUM ('text','image','video','pdf') | Type or classification of the record. |
| file_path | VARCHAR (255) | Storage path of the uploaded file. |
| file_type | VARCHAR (255) | MIME type or format of the uploaded file. |
| video_url | VARCHAR (255) | External video URL linked to the content. |
| status | ENUM ('pending','approved','rejected') | Current status of the record. |
| approved_by | BIGINT (20) UNSIGNED | Foreign key referencing the users table for the approver. |
| approved_at | TIMESTAMP | Date and time when the record was approved. |
| rejected_by | BIGINT (20) UNSIGNED | Foreign key referencing the users table for the rejecting administrator. |
| rejected_at | TIMESTAMP | Date and time when the record was rejected. |
| rejection_reason | TEXT | Reason why the content was rejected. |
| remarks | TEXT | Additional remarks related to content approval. |
| view_count | INT (10) UNSIGNED | Total number of views for the record. |
| created_by | BIGINT (20) UNSIGNED | Foreign key referencing the users table for the creator. |
| category | VARCHAR (255) | Category assigned to the record. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.12. Content Views Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| user_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table. |
| content_id | BIGINT (20) UNSIGNED | Foreign key referencing the contents table. |
| viewed_at | TIMESTAMP | Date and time when the record was viewed. |
| count | INT (10) UNSIGNED | Number of times the content was viewed by the user. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.13. Content Likes Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| content_id | BIGINT (20) UNSIGNED | Foreign key referencing the contents table. |
| user_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.14. Content Comments Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| content_id | BIGINT (20) UNSIGNED | Foreign key referencing the contents table. |
| user_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table. |
| body | TEXT | Main text body of the record. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.15. Saved Contents Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| user_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table. |
| content_id | BIGINT (20) UNSIGNED | Foreign key referencing the contents table. |
| saved_at | TIMESTAMP | Date and time when the content was saved. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.16. Categories Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| name | VARCHAR (255) | Name associated with the record. |
| slug | VARCHAR (255) | URL-friendly unique identifier of the category. |
| description | TEXT | Detailed description of the record. |
| parent_id | BIGINT (20) UNSIGNED | Foreign key referencing the parent category in the categories table. |
| order | INT (11) | Display order of the record. |
| type | VARCHAR (255) | Type or classification of the record. |
| is_active | BOOLEAN | Indicates whether the record is currently active. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.17. Events Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| title | VARCHAR (255) | Title of the record. |
| description | TEXT | Detailed description of the record. |
| image | VARCHAR (255) | Storage path of the related image file. |
| event_date | DATE | Date when the event will take place. |
| location | VARCHAR (255) | Location of the event. |
| status | ENUM ('pending','approved') | Current status of the record. |
| created_by | BIGINT (20) UNSIGNED | Foreign key referencing the users table for the creator. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |
| cancelled_at | TIMESTAMP | Date and time when the event was cancelled. |
| cancelled_by | BIGINT (20) UNSIGNED | Foreign key referencing the users table for the user who cancelled the record. |
| cancel_reason | TEXT | Reason why the event was cancelled. |

### Table G.18. Event Attendees Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| user_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table. |
| event_id | BIGINT (20) UNSIGNED | Foreign key referencing the events table. |
| registered_at | TIMESTAMP | Date and time when the user registered for the event. |
| status | ENUM ('pending','confirmed','cancelled','attended','no_show') | Current status of the record. |
| notes | TEXT | Additional notes related to the record. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.19. Event User Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| event_id | BIGINT (20) UNSIGNED | Foreign key referencing the events table. |
| user_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table. |
| registered_at | TIMESTAMP | Date and time when the user registered for the event. |
| status | VARCHAR (255) | Current status of the record. |
| checked_in_at | TIMESTAMP | Date and time when the attendee checked in. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.20. Attendees Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| event_id | BIGINT (20) UNSIGNED | Foreign key referencing the events table. |
| user_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table. |
| name | VARCHAR (255) | Name associated with the record. |
| email | VARCHAR (255) | Email address associated with the record. |
| phone | VARCHAR (255) | Contact phone number of the applicant or user. |
| status | VARCHAR (255) | Current status of the record. |
| checked_in_at | TIMESTAMP | Date and time when the attendee checked in. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.21. Event Likes Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| event_id | BIGINT (20) UNSIGNED | Foreign key referencing the events table. |
| user_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.22. Event Comments Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| event_id | BIGINT (20) UNSIGNED | Foreign key referencing the events table. |
| user_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table. |
| body | TEXT | Main text body of the record. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.23. Documents Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| title | VARCHAR (255) | Title of the record. |
| description | TEXT | Detailed description of the record. |
| file_path | VARCHAR (255) | Storage path of the uploaded file. |
| file_name | VARCHAR (255) | Original name of the uploaded file. |
| file_type | VARCHAR (255) | MIME type or format of the uploaded file. |
| file_size | BIGINT (20) UNSIGNED | Size of the uploaded file. |
| category | VARCHAR (255) | Category assigned to the record. |
| viewable_by | LONGTEXT | JSON list of roles allowed to view the document. |
| password | VARCHAR (255) | Hashed password required to access a protected document. |
| is_published | BOOLEAN | Indicates whether the record is published. |
| is_featured | BOOLEAN | Indicates whether the record is featured. |
| requires_login | BOOLEAN | Indicates whether login is required to access the document. |
| expires_at | TIMESTAMP | Expiration date and time of the record. |
| download_count | INT (11) | Total number of downloads for the record. |
| view_count | INT (11) | Total number of views for the record. |
| uploaded_by | BIGINT (20) UNSIGNED | Foreign key referencing the users table for the uploader. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |
| deleted_at | TIMESTAMP | Date and time when the record was soft-deleted. |

### Table G.24. Document Views Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| document_id | BIGINT (20) UNSIGNED | Foreign key referencing the documents table. |
| user_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table. |
| ip_address | VARCHAR (45) | IP address of the client that accessed the record. |
| user_agent | TEXT | Browser or device user-agent string of the client. |
| country | VARCHAR (255) | Detected country of the viewer. |
| city | VARCHAR (255) | Detected city of the viewer. |
| device_type | VARCHAR (255) | Detected device type of the viewer. |
| browser | VARCHAR (255) | Detected browser of the viewer. |
| platform | VARCHAR (255) | Detected operating system platform of the viewer. |
| referrer | VARCHAR (255) | Referring URL of the document view. |
| viewed_at | TIMESTAMP | Date and time when the record was viewed. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.25. Document Downloads Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| document_id | BIGINT (20) UNSIGNED | Foreign key referencing the documents table. |
| user_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table. |
| ip_address | VARCHAR (45) | IP address of the client that accessed the record. |
| user_agent | TEXT | Browser or device user-agent string of the client. |
| downloaded_at | TIMESTAMP | Date and time when the file was downloaded. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.26. Document Likes Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| document_id | BIGINT (20) UNSIGNED | Foreign key referencing the documents table. |
| user_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.27. Document Comments Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| document_id | BIGINT (20) UNSIGNED | Foreign key referencing the documents table. |
| user_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table. |
| body | TEXT | Main text body of the record. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.28. Announcements Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| title | VARCHAR (255) | Title of the record. |
| content | TEXT | Content text of the record. |
| type | ENUM ('info','warning','success','danger') | Type or classification of the record. |
| target_audience | ENUM ('all','working','cbma_student','guest','sub_admin') | Audience group targeted by the announcement. |
| is_active | BOOLEAN | Indicates whether the record is currently active. |
| is_pinned | BOOLEAN | Indicates whether the record is pinned. |
| start_date | DATETIME | Start date and time when the announcement becomes visible. |
| end_date | DATETIME | End date and time when the announcement stops being visible. |
| created_by | BIGINT (20) UNSIGNED | Foreign key referencing the users table for the creator. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.29. FAQs Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| question | VARCHAR (255) | Frequently asked question text. |
| answer | TEXT | Answer to the frequently asked question. |
| order | INT (11) | Display order of the record. |
| is_active | BOOLEAN | Indicates whether the record is currently active. |
| category | VARCHAR (255) | Category assigned to the record. |
| created_by | BIGINT (20) UNSIGNED | Foreign key referencing the users table for the creator. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.30. Franchise Applications Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| user_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table. |
| full_name | VARCHAR (255) | Full name of the franchise applicant. |
| email | VARCHAR (255) | Email address associated with the record. |
| phone | VARCHAR (255) | Contact phone number of the applicant or user. |
| address | TEXT | Address of the applicant or user. |
| occupation | VARCHAR (255) | Occupation of the franchise applicant. |
| employment_status | ENUM ('employed','self_employed','business_owner') | Employment status of the franchise applicant. |
| current_employer | VARCHAR (255) | Current employer of the franchise applicant. |
| current_position | VARCHAR (255) | Current job position of the franchise applicant. |
| years_of_experience | INT (11) | Years of work experience of the franchise applicant. |
| monthly_income | DECIMAL (10,2) | Monthly income declared by the franchise applicant. |
| investment_capacity | DECIMAL (10,2) | Declared investment capacity of the franchise applicant. |
| business_name | VARCHAR (255) | Proposed or existing business name. |
| business_type | ENUM ('new','existing') | Indicates whether the business is new or existing. |
| preferred_franchise_name | VARCHAR (255) | Preferred franchise brand or name. |
| preferred_locations | TEXT | Preferred franchise location or locations. |
| additional_locations | TEXT | Additional preferred franchise locations. |
| franchise_type | ENUM ('food','retail','service','education','other') | Type of franchise being applied for. |
| other_franchise_type | TEXT | Other franchise type specified by the applicant. |
| meeting_type | ENUM ('f2f','online') | Preferred meeting type for franchise discussion. |
| availability_schedule | TEXT | Applicant availability schedule for meetings. |
| additional_notes | TEXT | Additional notes provided by the applicant. |
| documents | LONGTEXT | JSON list of uploaded application documents. |
| status | ENUM ('pending','under_review','approved','rejected','more_info_required') | Current status of the record. |
| admin_notes | TEXT | Notes added by the reviewing administrator. |
| reviewed_by | BIGINT (20) UNSIGNED | Foreign key referencing the users table for the reviewer. |
| reviewed_at | TIMESTAMP | Date and time when the application was reviewed. |
| approved_at | TIMESTAMP | Date and time when the record was approved. |
| rejected_at | TIMESTAMP | Date and time when the record was rejected. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.31. Chat Groups Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| name | VARCHAR (255) | Name associated with the record. |
| description | VARCHAR (255) | Detailed description of the record. |
| allowed_roles | LONGTEXT | JSON list of roles allowed to access the chat group or conversation. |
| created_by | BIGINT (20) UNSIGNED | Foreign key referencing the users table for the creator. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.32. Chat Group Members Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| chat_group_id | BIGINT (20) UNSIGNED | Foreign key referencing the chat_groups table. |
| user_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table. |
| is_admin | BOOLEAN | Indicates whether the member has administrator privileges in the group. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.33. Messages Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| sender_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table for the message sender. |
| receiver_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table for the message receiver. |
| group_id | BIGINT (20) UNSIGNED | Foreign key referencing the chat_groups table. |
| message | TEXT | Message text of the record. |
| type | VARCHAR (255) | Type or classification of the record. |
| file_path | VARCHAR (255) | Storage path of the uploaded file. |
| is_read | BOOLEAN | Indicates whether the record has been read. |
| read_at | TIMESTAMP | Date and time when the record was marked as read. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.34. Chat Conversations Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| type | ENUM ('direct','group') | Type or classification of the record. |
| name | VARCHAR (255) | Name associated with the record. |
| created_by | BIGINT (20) UNSIGNED | Foreign key referencing the users table for the creator. |
| allowed_roles | LONGTEXT | JSON list of roles allowed to access the chat group or conversation. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.35. Chat Participants Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| conversation_id | BIGINT (20) UNSIGNED | Foreign key referencing the chat_conversations table. |
| user_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.36. Chat Messages Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| conversation_id | BIGINT (20) UNSIGNED | Foreign key referencing the chat_conversations table. |
| sender_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table for the message sender. |
| message | TEXT | Message text of the record. |
| is_read | BOOLEAN | Indicates whether the record has been read. |
| read_at | TIMESTAMP | Date and time when the record was marked as read. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.37. Notifications Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | CHAR (36) | Unique identification number of the record. |
| type | VARCHAR (255) | Type or classification of the record. |
| notifiable_type | VARCHAR (255) | Polymorphic model type of the notification recipient. |
| notifiable_id | BIGINT (20) UNSIGNED | Polymorphic identifier of the notification recipient. |
| data | TEXT | JSON payload containing notification details. |
| read_at | TIMESTAMP | Date and time when the record was marked as read. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.38. Archive Settings Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| purge_after_days | INT (10) UNSIGNED | Number of days archived users are retained before permanent deletion. |
| updated_by | BIGINT (20) UNSIGNED | Foreign key referencing the users table for the last updater. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.39. Expenses Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| user_id | BIGINT (20) UNSIGNED | Foreign key referencing the users table. |
| type | ENUM ('expense','income') | Type or classification of the record. |
| amount | DECIMAL (12,2) | Monetary amount of the transaction. |
| category | VARCHAR (255) | Category assigned to the record. |
| notes | TEXT | Additional notes related to the record. |
| transaction_date | TIMESTAMP | Date and time of the financial transaction. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |
| deleted_at | TIMESTAMP | Date and time when the record was soft-deleted. |

### Table G.40. Activity Log Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| log_name | VARCHAR (255) | Name of the activity log channel. |
| description | TEXT | Detailed description of the record. |
| subject_type | VARCHAR (255) | Polymorphic model type of the logged subject. |
| event | VARCHAR (255) | Event name associated with the activity log entry. |
| subject_id | BIGINT (20) UNSIGNED | Polymorphic identifier of the logged subject. |
| causer_type | VARCHAR (255) | Polymorphic model type of the user who caused the activity. |
| causer_id | BIGINT (20) UNSIGNED | Polymorphic identifier of the user who caused the activity. |
| properties | LONGTEXT | JSON properties related to the logged activity. |
| batch_uuid | CHAR (36) | UUID identifying a batch of related activity logs. |
| created_at | TIMESTAMP | Date and time when the record was created. |
| updated_at | TIMESTAMP | Date and time when the record was last updated. |

### Table G.41. Failed Jobs Table Fields

| Fields | Data Type (Length) | Description |
| ------ | ------------------ | ----------- |
| id | BIGINT (20) UNSIGNED | Unique identification number of the record. |
| uuid | VARCHAR (255) | Universally unique identifier of the failed job. |
| connection | TEXT | Queue connection name of the failed job. |
| queue | TEXT | Queue name where the failed job was running. |
| payload | LONGTEXT | Serialized payload of the failed job. |
| exception | LONGTEXT | Exception details of the failed job. |
| failed_at | TIMESTAMP | Date and time when the job failed. |

