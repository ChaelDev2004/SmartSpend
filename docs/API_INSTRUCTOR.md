# Instructor API (updated)

Base path: `/api/instructor`  
Auth: `Authorization: Bearer {sanctum_token}`

Envelope used by modules/activities:

```json
{ "success": true, "message": "...", "data": { } }
```

---

## How it works (today)

### 1) Instant draft create (modules & activities)

Web and API now follow the same flow:

1. **Create** with little or no body → server makes an **Untitled** draft.
2. Open the **detail** resource (`GET` show).
3. **Update** title, description, due date, audience, and upload files there.
4. Students are **not** notified on draft create, and unpublished `Untitled Activity` drafts stay hidden from student lists. Full create (with a real title) still notifies.
5. `due_date` is optional. Draft create always stores `due_date: null`. Students only see a due date after the instructor sets one. The create timestamp is never used as a deadline.
6. Instructor and student APIs return the **same** due-date contract from `Activity::dueDatePayload()`:
   - `due_date`: `Y-m-d H:i:s` in `Asia/Manila`, or `null`
   - `due_at`: ISO-8601 with `+08:00`, or `null`
   - `has_due_date`, `is_past_due`, `timezone`, `server_time`, `server_time_iso`
   - `is_past_due` is `true` only when a real due date exists and server time is past it. A newly created activity with a future due date, or with no due date, is **not** overdue.
7. Accept either `due_date` or `due_at` on create/update. Offset-aware `due_at` wins when both are sent. Naive datetimes are stored as Manila wall-clock time. Date-only values become `23:59:59` that local day.

Full instructor due-date request/response examples, storage rules, and mobile checklist: [`docs/API_INSTRUCTOR_DUE_DATE.md`](API_INSTRUCTOR_DUE_DATE.md).

| | Draft | Full create |
|---|---|---|
| Trigger | Empty/omitted `title`, or `draft: true` | Non-empty `title` |
| Default title | `Untitled Module` / `Untitled Activity` | Your title |
| Notify students | No (unless you force `notify: true`) | Yes (default) |
| Visible to students | No, until a real title is saved | Yes |
| Due date | Ignored / stored as `null` | Only if the instructor sends `due_date` |
| Next step | `PUT` detail + attachments | Already live |

---

### 2) Dashboard class filter + charts

`GET /api/instructor/dashboard` mirrors the web class dropdown:

- Optional `?class_id=` filters summary stats and `class_charts` to one class.
- `data.filter.options[]` always lists every class with **students · submitted · graded** for the dropdown label.
- Each `class_charts[]` item includes counts plus last-6-months series (`months`, `month_labels`).

---

### 3) Grading

Still activity-scoped (no global grades index API):

- List ungraded: `GET /activities/{activityId}/grade`
- Grade one: `POST /submissions/{submissionId}/grade` with `{ "score", "feedback?" }`

---

## Endpoints changed today

### Create module (draft or full)

`POST /api/instructor/classes/{classId}/modules`

**Draft (recommended mobile/web parity)**

```http
POST /api/instructor/classes/12/modules
Content-Type: application/json

{}
```

or `{ "draft": true }`

**Full create**

```json
{
  "title": "Week 1 — Budgeting",
  "description": "Read and answer…",
  "audience": "student"
}
```

`audience`: `student` | `guest` | `both` (draft default: `student`)

The instructor chooses who can see the module. `guest` and `both` publish it to the guest modules feed after a real title is saved. Responses include `audience_options`, `guest_can_see`, and `guest_feed_id`.

**Response (201) highlights**

```json
{
  "success": true,
  "message": "Draft module created. Update title, description, files, and visibility on the detail endpoint.",
  "data": {
    "module": { "id": 55, "title": "Untitled Module", "audience": "student" },
    "is_draft": true,
    "notified_students": 0,
    "next": {
      "show": "/api/instructor/modules/55",
      "update": "/api/instructor/modules/55"
    }
  }
}
```

Then:

- `GET /api/instructor/modules/{id}` — detail + view stats  
- `PUT /api/instructor/modules/{id}` — title, description, audience, files (`multipart/form-data` supported)

Who can see the module, and how students/guests open every attachment: [`docs/API_MODULES.md`](API_MODULES.md).

---

### Create activity (draft or full)

`POST /api/instructor/classes/{classId}/activities`

**Draft**

```json
{}
```

**Full**

```json
{
  "title": "Quiz 1",
  "description": "Submit PDF",
  "due_date": "2026-05-01",
  "points": 100
}
```

**Response** includes `is_draft` and `next.show` / `next.update` pointing at `/api/instructor/activities/{id}`.

---

### Dashboard

`GET /api/instructor/dashboard`  
`GET /api/instructor/dashboard?class_id=12`

**Useful `data` fields**

| Field | Meaning |
|--------|---------|
| `filter.class_id` | Active filter or `null` (all classes) |
| `filter.options[]` | Dropdown: `id`, `name`, `students`, `submitted`, `graded`, `label` |
| `summary` | `students`, `submitted`, `graded`, `pending`, `modules`, `classes` for the current filter |
| `class_charts[]` | Per-class chart: counts + `months` + `month_labels` + export URLs |
| `monthly_submissions` | Aggregate last 6 months map `Y-m → count` |
| `month_labels` | Ordered month keys for charts |

**Client pattern (same as web)**

1. Load dashboard once → build dropdown from `filter.options`.
2. On change, call `GET .../dashboard?class_id={id}` (or omit for all).
3. Draw charts from `class_charts[0]` when filtered, or loop `class_charts` for all.

Example option label:

`BSBA 1A — 40 students · 12 submitted · 8 graded`

---

## Related instructor routes (unchanged but useful)

| Method | Path | Purpose |
|--------|------|---------|
| GET | `/classes` | Class list (`?semester=all\|ending_soon\|no_end\|active_term`) |
| GET | `/classes/{id}/modules` | List modules |
| GET | `/classes/{id}/activities` | List activities |
| GET | `/activities/{id}/submissions` | Submissions for grading UI |
| POST | `/submissions/{id}/grade` | Save score |
| POST | `/activities/{id}/notify` | Remind missing students |
| GET | `/dashboard/export?format=csv\|json` | Export all classes |
| GET | `/activities/{id}/submissions/{submissionId}/download?inline=1` | View a student's submitted file (works for archived classes too) |

Opening activity and submission files (instructor + student): [`docs/API_ACTIVITY_FILES.md`](API_ACTIVITY_FILES.md).

---

## Create class (academic year + semester)

Instructors **cannot** invent academic years/semesters. The Dean creates the calendar; instructors only pick from it.

### How it works

1. App calls `GET /api/instructor/academic-years` to fill the year + semester pickers.
2. User picks a **year**, then a **semester** belonging to that year.
3. App posts `POST /api/instructor/classes` with name, course code, year id, and semester id.
4. Server attaches the class to that semester and sets `semester_ends_at` from the Dean semester end date (auto-archive later).

If `data` from academic-years is empty (`can_create_class: false`), disable Create and show: ask the Dean to add a year **and** at least one semester.

### 1) List calendar options

`GET /api/instructor/academic-years`

Only **active** years that still have at least one **active** semester are returned (years with zero semesters are hidden so the semester dropdown never looks “stuck”).

```json
{
  "success": true,
  "message": "Academic years loaded.",
  "can_create_class": true,
  "data": [
    {
      "id": 1,
      "name": "2026-2027",
      "starts_on": "2026-08-01",
      "ends_on": "2027-07-31",
      "semesters": [
        {
          "id": 1,
          "name": "1st Semester",
          "code": "1st",
          "starts_on": "2026-08-01",
          "ends_on": "2026-12-15",
          "is_active": true
        }
      ]
    }
  ]
}
```

**Empty calendar**

```json
{
  "success": true,
  "message": "No active academic year with semesters yet. Ask the Dean to create the academic calendar first.",
  "can_create_class": false,
  "data": []
}
```

**Mobile UI pattern**

1. Bind year dropdown to `data[]`.
2. On year change, bind semester dropdown to that year’s `semesters[]`.
3. Keep semester disabled until a year with `semesters.length > 0` is selected.
4. If `can_create_class === false`, hide/disable the create form.

### 2) Create the class

`POST /api/instructor/classes`  
`Content-Type: application/json`

```json
{
  "name": "CBMA 2D – Financial Accounting",
  "course_code": "ACCT-101",
  "academic_year_id": 1,
  "academic_semester_id": 1
}
```

| Field | Required | Notes |
|--------|----------|--------|
| `name` | Yes | Class display name |
| `course_code` | Yes | Letters/numbers/`-`/`_`; unique among active classes |
| `academic_year_id` | Yes | Must exist in Dean calendar |
| `academic_semester_id` | Yes | Must belong to that year and be active |

**Success (201)**

```json
{
  "success": true,
  "message": "Class created successfully",
  "data": {
    "class": {
      "id": 42,
      "name": "CBMA 2D – Financial Accounting",
      "course_code": "ACCT-101",
      "join_code": "CBMAX9K2",
      "academic_semester_id": 1,
      "academic_semester": {
        "id": 1,
        "name": "1st Semester",
        "code": "1st",
        "academic_year": { "id": 1, "name": "2026-2027" }
      },
      "semester_ends_at": "2026-12-15"
    },
    "academic_year_id": 1,
    "academic_semester_id": 1,
    "chat_group_id": 18,
    "join_code": "CBMAX9K2",
    "join_url": "https://example.com/join/CBMAX9K2",
    "qr_code_url": "https://example.com/qrcodes/...",
    "qr_code_base64": "..."
  }
}
```

**Common validation errors (422)**

| Message | Cause |
|---------|--------|
| `Select an academic year created by the Dean.` | Missing `academic_year_id` |
| `Select a semester for this class.` | Missing `academic_semester_id` |
| `That semester is not available for the selected academic year.` | Semester not in that year / inactive |
| `Course code is required.` / `already used` | Bad or duplicate `course_code` |

---

## Auth note

- Most `/api/instructor/*` routes use `auth:sanctum`.
- Dashboard / class CRUD controller also applies `role:instructor_admin`.

---

## Mobile checklist

1. **New module button** → `POST .../modules` with `{}` → navigate to module detail with returned `id`.  
2. **New activity button** → `POST .../activities` with `{}` → navigate to activity detail.  
3. **Dashboard filter** → use `filter.options` + `?class_id=` + `class_charts` / `summary`.  
4. **Grade** → pending list then `POST .../grade`.  
5. **Create class** → `GET .../academic-years` → pick year/semester → `POST .../classes` with both ids.
