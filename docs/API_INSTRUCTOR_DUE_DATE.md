# Instructor due-date API

Base path: `/api/instructor`  
Auth: `Authorization: Bearer {sanctum_token}`  
Timezone: `Asia/Manila` (`APP_TIMEZONE`)

Envelope:

```json
{ "success": true, "message": "...", "data": { } }
```

Instructor and student activity APIs return the **same** due-date fields. After the instructor saves a deadline, students receive that same Manila time.

---

## How it works

1. Instructor logs in and gets a Sanctum token.
2. Instructor creates an activity (draft or full create).
3. Server stores `due_date` as Manila wall-clock time, or `null` if no deadline was sent.
4. Every instructor activity payload is built from `Activity::dueDatePayload()`.
5. Student list, class activities, show, dashboard, deadlines, and calendar read that same payload.
6. Overdue is true only when a real due date exists **and** server time is past it.

Web classwork uses the same store/read path. The web form posts `datetime-local` values such as `2026-12-08T17:00`. The API may send `due_date` or `due_at`. Both become the same stored Manila value.

```
Instructor web / mobile
        │
        │  due_date or due_at
        ▼
Activity::setDueDateAttribute()
        │  store Y-m-d H:i:s in Asia/Manila
        ▼
Activity::dueDatePayload()
        │
        ├── Instructor API  (create / list / show / update / submissions / grade)
        └── Student API     (list / class / show / dashboard / calendar)
```

### Draft vs published

| | Draft | Full create |
|---|---|---|
| Trigger | `{}`, empty `title`, or `draft: true` | Non-empty `title` |
| Title | `Untitled Activity` | Your title |
| Due date stored | Always `null` | Only if `due_date` / `due_at` is sent |
| Visible to students | No | Yes |
| Students notified | No | Yes, unless `notify: false` |

A draft ignores any due date in the create body. Set the real title and due date on `PUT /api/instructor/activities/{id}`. Students never see `created_at` as a deadline.

### Overdue rule

| Situation | `has_due_date` | `is_past_due` | Student open status |
|---|---|---|---|
| No due date | `false` | `false` | `Pending` |
| Due date still in the future | `true` | `false` | `Pending` |
| Due date already passed, not submitted | `true` | `true` | `Overdue` |

`is_past_due` compares `due_date` with `server_time` in `Asia/Manila`. A newly created activity with a future deadline, or with no deadline, is **not** overdue.

Students may still submit after the due date. That turn-in is labeled **Late**. Database `status` stays `submitted` / `graded`.

---

## Shared due-date fields

Every instructor activity object includes:

```json
{
  "due_date": "2026-12-08 17:00:00",
  "due_at": "2026-12-08T17:00:00+08:00",
  "due_date_display": "Dec 08, 2026 5:00 PM",
  "has_due_date": true,
  "timezone": "Asia/Manila",
  "is_past_due": false,
  "server_time": "2026-12-07 23:09:48",
  "server_time_iso": "2026-12-07T23:09:48+08:00"
}
```

No due date:

```json
{
  "due_date": null,
  "due_at": null,
  "due_date_display": null,
  "has_due_date": false,
  "timezone": "Asia/Manila",
  "is_past_due": false
}
```

| Field | Meaning |
|---|---|
| `due_date` | Manila wall-clock `Y-m-d H:i:s`, or `null` |
| `due_at` | Same instant as ISO-8601 with `+08:00`, or `null` |
| `due_date_display` | UI string such as `Dec 08, 2026 5:00 PM` |
| `has_due_date` | `true` only when a real deadline was set |
| `is_past_due` | `true` only when `has_due_date` is true and server time is past `due_date` |
| `timezone` | Always `Asia/Manila` |
| `server_time` / `server_time_iso` | Current Manila server clock |

Parse `due_date` as local Manila time, or parse `due_at`. Do **not** treat a naive `due_date` as UTC. Do **not** fall back to `created_at` when `due_date` is `null`.

---

## How incoming due dates are stored

Send either `due_date` or `due_at`. If both are present, `due_at` wins.

| Sent value | Stored / returned `due_date` |
|---|---|
| `"2026-12-08 17:00:00"` | `2026-12-08 17:00:00` |
| `"2026-12-08T17:00"` (web datetime-local) | `2026-12-08 17:00:00` |
| `"2026-12-08T17:00:00+08:00"` | `2026-12-08 17:00:00` |
| `"2026-12-08T09:00:00Z"` | `2026-12-08 17:00:00` |
| `"2026-12-08"` | `2026-12-08 23:59:59` |
| `null` or `""` on update | clears the deadline |
| omitted on update | keeps the current due date |

Naive strings are Manila local time. Strings that end with `Z` or an offset are converted from that instant into Manila time.

---

## Auth

`POST /api/login`

```json
{
  "email": "instructor@dev.test",
  "password": "password"
}
```

Token is `data.token`. Send:

```http
Authorization: Bearer {token}
Accept: application/json
Content-Type: application/json
```

---

## Endpoints

All of these return the shared due-date fields on the activity object.

| Method | Path | Due-date role |
|---|---|---|
| `GET` | `/api/instructor/classes` | Pick a class id |
| `POST` | `/api/instructor/classes/{classId}/activities` | Create draft or published activity |
| `GET` | `/api/instructor/classes/{classId}/activities` | Class activity list |
| `GET` | `/api/instructor/activities/{id}` | Activity detail + stats |
| `PUT` | `/api/instructor/activities/{id}` | Save title, due date, files |
| `DELETE` | `/api/instructor/activities/{id}` | Delete activity |
| `GET` | `/api/instructor/activities/{id}/submissions` | Submissions + activity due fields |
| `GET` | `/api/instructor/activities/{id}/submissions/{submissionId}` | One submission + activity due fields |
| `GET` | `/api/instructor/activities/{id}/grade` | Ungraded list + activity due fields |
| `POST` | `/api/instructor/submissions/{submissionId}/grade` | Save score; response is the submission |

Student read-back uses the same `due_date`:

| Method | Path |
|---|---|
| `GET` | `/api/student/activities` |
| `GET` | `/api/student/classes/{classId}/activities` |
| `GET` | `/api/student/classes/{classId}/activities/{activityId}` |
| `GET` | `/api/student/dashboard` |

---

## 1) Create activity

`POST /api/instructor/classes/{classId}/activities`

### Draft (matches the instructor web “New activity” button)

```http
POST /api/instructor/classes/3/activities
Authorization: Bearer {token}
Content-Type: application/json

{}
```

or `{ "draft": true }`

Live draft response:

```json
{
  "success": true,
  "message": "Draft activity created. Update title, due date, and files on the detail endpoint.",
  "data": {
    "activity": {
      "id": 48,
      "title": "Untitled Activity",
      "due_date": null,
      "due_at": null,
      "has_due_date": false,
      "is_past_due": false,
      "is_draft": true,
      "timezone": "Asia/Manila",
      "server_time": "2026-12-07 23:09:47"
    },
    "is_draft": true,
    "next": {
      "show": "http://127.0.0.1:8000/api/instructor/activities/48",
      "update": "http://127.0.0.1:8000/api/instructor/activities/48"
    }
  }
}
```

### Full create

```json
{
  "title": "Quiz 1",
  "description": "Submit PDF",
  "due_date": "2026-12-08 17:00:00",
  "points": 100
}
```

`due_at` can replace `due_date`.

Live full-create response (`201`):

```json
{
  "success": true,
  "message": "Activity created successfully.",
  "data": {
    "activity": {
      "id": 49,
      "class_id": 3,
      "title": "Due Align Probe Quiz",
      "due_date": "2026-12-08 17:00:00",
      "due_at": "2026-12-08T17:00:00+08:00",
      "due_date_display": "Dec 08, 2026 5:00 PM",
      "has_due_date": true,
      "is_past_due": false,
      "is_draft": false,
      "timezone": "Asia/Manila",
      "points": 100,
      "server_time": "2026-12-07 23:09:48",
      "server_time_iso": "2026-12-07T23:09:48+08:00"
    },
    "is_draft": false
  }
}
```

`is_past_due` is `false` because `2026-12-08 17:00:00` is still after `server_time`.

---

## 2) List / show

`GET /api/instructor/classes/{classId}/activities`  
`GET /api/instructor/activities/{id}`

Show returns:

```json
{
  "success": true,
  "data": {
    "activity": {
      "id": 49,
      "due_date": "2026-12-08 17:00:00",
      "due_at": "2026-12-08T17:00:00+08:00",
      "due_date_display": "Dec 08, 2026 5:00 PM",
      "has_due_date": true,
      "is_past_due": false,
      "timezone": "Asia/Manila"
    },
    "stats": {
      "total_students": 0,
      "submission_count": 0,
      "submission_rate": 0
    }
  }
}
```

The same `due_date` is on the class list item.

---

## 3) Update / publish

`PUT /api/instructor/activities/{id}`

Publish a draft:

```json
{
  "title": "Quiz 1",
  "due_date": "2026-12-08 17:00:00",
  "points": 100
}
```

`title` is required only when you send it. `description` is optional.

UTC from a mobile clock is converted to Manila:

```json
{
  "title": "Quiz 1",
  "due_at": "2026-12-08T09:00:00Z"
}
```

That stored and returned `due_date` is `2026-12-08 17:00:00`.

Date-only values become end of that Manila day:

```json
{ "title": "Quiz 1", "due_date": "2026-12-09" }
```

Returned `due_date`: `2026-12-09 23:59:59`.

Clear the deadline:

```json
{ "title": "Quiz 1", "due_date": null }
```

Returned: `due_date: null`, `has_due_date: false`, `is_past_due: false`.

First publish of an `Untitled Activity` (saving a real title) notifies students. Later edits send an update notification. Notification payload `due_date` is the same Manila string, or `null`.

---

## 4) Submissions and grading

`GET /api/instructor/activities/{id}/submissions`  
`GET /api/instructor/activities/{id}/grade`

`data.activity` uses the same due-date fields. Each submission includes:

- `is_late`
- `display_status` / `status_label` (`Late`, `Graded · Late`, `Submitted`, …)

Late is based on `submitted_at` vs the stored Manila due date.

---

## 5) Student sees the same due date

After instructor create/update, the student show endpoint returns the same values.

Instructor `GET /api/instructor/activities/49`:

```json
{ "due_date": "2026-12-08 17:00:00", "due_at": "2026-12-08T17:00:00+08:00" }
```

Student `GET /api/student/classes/3/activities/49`:

```json
{
  "due_date": "2026-12-08 17:00:00",
  "due_at": "2026-12-08T17:00:00+08:00",
  "due_date_display": "Dec 08, 2026 5:00 PM",
  "has_due_date": true,
  "is_past_due": false,
  "display_status": "Pending"
}
```

Untitled drafts return `404` on student activity show. Students never see the draft create time as a due date.

---

## Mobile checklist (instructor)

1. Login → keep `data.token`.
2. `GET /api/instructor/classes` → pick `class_id`.
3. New activity button → `POST /api/instructor/classes/{classId}/activities` with `{}`.
4. Open `GET /api/instructor/activities/{id}`.
5. Save the due date with `PUT /api/instructor/activities/{id}`:
   - send local picker time as `due_date: "YYYY-MM-DD HH:mm:ss"`, or
   - send ISO `due_at` with offset / `Z`.
6. Bind the picker from `due_date` or `due_at`. Show `due_date_display`.
7. Treat overdue from `is_past_due` / `has_due_date`, using `server_time` if the phone clock is wrong.
8. After save, students must receive that same `due_date`. If `due_date` is `null`, show **No due date**.

---

## Common mistakes

| Mistake | Result |
|---|---|
| Parse naive `due_date` as UTC, then convert to local | Phone shows a different hour than the instructor web form |
| Use `created_at` when `due_date` is `null` | New activity looks overdue |
| Mark overdue from the phone clock only | Clock drift disagrees with the server |
| Send a due date on draft create | Server still stores `null` until update |
| Compare ISO `Z` without converting to Manila | Instructor 5:00 PM can look like 9:00 AM |

---

## Auth / roles

`/api/instructor` activity routes require a Sanctum token. The dashboard / class CRUD controller also applies `role:instructor_admin`.
