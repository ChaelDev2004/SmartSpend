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
4. Students are **not** notified on draft create. Full create (with a real title) still notifies.

| | Draft | Full create |
|---|---|---|
| Trigger | Empty/omitted `title`, or `draft: true` | Non-empty `title` |
| Default title | `Untitled Module` / `Untitled Activity` | Your title |
| Notify students | No (unless you force `notify: true`) | Yes (default) |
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
