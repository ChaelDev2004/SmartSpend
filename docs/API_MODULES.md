# Instructor modules API

Learning modules created by an instructor. These are **not graded**.

Auth: `Authorization: Bearer {sanctum_token}`

Instructor envelope:

```json
{ "success": true, "message": "...", "data": { } }
```

Student envelope is the same. Guest / member module lists use `success` + `data.modules`.

---

## How it works

1. Instructor creates a module in a class they own.
2. Instructor chooses **who can see it** with `audience`:
   - `student` — enrolled students of that class
   - `guest` — guest accounts (and instructors browsing in guest mode)
   - `both` — enrolled students **and** guests

   Instructor list/show/create/update responses include `audience_options` so the app can render **Students / Guests / Students & Guests**. After a guest audience is saved, `guest_can_see` is `true` and `guest_feed_id` is the id guests use.
3. Instructor uploads files on update (`multipart/form-data`).
4. After a real title is saved, the chosen audience can list the module, open it, and open **every** attachment.
5. Opening a student module records a view. The instructor then sees who viewed it.

```
Instructor
  POST /api/instructor/classes/{classId}/modules
  PUT  /api/instructor/modules/{id}   (title, audience, files)
        │
        ├── audience student | both
        │     Students of that class
        │     GET /api/student/modules
        │     GET /api/student/classes/{classId}/modules/{id}
        │     GET /api/student/modules/{id}/attachments/{fileId}/download
        │
        └── audience guest | both
              Guest accounts
              GET /api/guest/modules
              GET /api/guest/modules/{memberModuleId}
              GET /api/guest/modules/{memberModuleId}/attachments/{fileId}/download

              Instructors in guest mode (see "Guest modules feed" below)
              GET /api/instructor/guest/modules
              GET /api/instructor/guest/modules/{memberModuleId}
              GET /api/instructor/guest/modules/{memberModuleId}/attachments/{fileId}/download
```

Untitled drafts (`Untitled Module`) stay hidden from students and guests until the instructor saves a real title.

Working, non-working, and business accounts **do not** receive instructor class modules. Those roles only see Super Admin member modules published to their role.

---

## Who can see a module

| Audience on the module | Instructor (owner) | Enrolled students of that class | Guests | Working / non-working / business | Other students / other instructors |
|---|---|---|---|---|---|
| `student` | Yes | Yes, after a real title is saved | No | No | No |
| `guest` | Yes | No | Yes, after a real title is saved | No | No |
| `both` | Yes | Yes | Yes | No | No |
| Draft `Untitled Module` | Yes | Hidden | Hidden | No | No |

Students must be enrolled in the class. A student cannot open another class’s module, even with a guessed id.

Guests never join a class. Guest-visible instructor modules appear in the guest **Modules** feed as published member modules (`from_instructor: true`).

---

## How viewers see attachments

Every student / guest / instructor module payload now includes the **full** `attachments[]` list. Each file has URLs the app can open immediately.

| Field | Use |
|---|---|
| `id` | Attachment id for the download route |
| `original_name` / `file_name` | Display name |
| `kind` | `image` · `pdf` · `video` · `audio` · `text` · `word` · `sheet` · `slides` · `archive` · `other` |
| `can_preview` | `true` for image / pdf / video / audio / text |
| `file_url` / `media_url` | Direct file URL (`/media/...`). Use this to show images, PDFs, video, audio in the viewer |
| `view_url` / `preview_url` | Authenticated download route with `?inline=1` (browser/app preview) |
| `download_url` | Authenticated download (save to device) |

### Open a file

**Students**

```http
GET /api/student/modules/55/attachments/9f1c.../download?inline=1
Authorization: Bearer {student_token}
```

**Guests**

```http
GET /api/guest/modules/12/attachments/9f1c.../download?inline=1
Authorization: Bearer {guest_token}
```

`12` is the **guest feed id** (`member_modules.id`), not the class module id.

Omit `inline=1` to download the original filename.

`file_url` can also be loaded directly for in-app preview. The download routes still check class enrollment / guest audience before sending the file.

---

## Guest modules feed (guests and instructors in guest mode)

Two callers use the same feed and get the same response shape. Only the base path differs.

| Caller | Base path | Requirement |
|---|---|---|
| Guest account | `/api/guest` | Bearer token of a `guest` user |
| Instructor browsing as guest | `/api/instructor/guest` | Instructor token **after** `POST /api/instructor/guest-mode/enter` |

An instructor calling `/api/instructor/guest/...` without entering guest mode gets:

```json
{ "success": false, "message": "Enter guest mode first. POST /api/instructor/guest-mode/enter" }
```
(HTTP 403). Leave with `POST /api/instructor/guest-mode/exit`; check with `GET /api/instructor/guest-mode`.

Every `download_url` / `view_url` in a response points back to the base path that served it, so the app can follow them as-is.

### 1. List modules

```http
GET {base}/modules?search=budget&type=all&per_page=20&page=1
Authorization: Bearer {token}
```

| Query | Default | Notes |
|---|---|---|
| `search` | — | Matches title or description |
| `type` | `all` | `file` · `video` · `image` · … |
| `per_page` | `20` | 1–50 |
| `page` | `1` | |

```json
{
  "success": true,
  "data": {
    "module_role": "guest",
    "module_label": "Guest",
    "modules": [
      {
        "id": 2,
        "class_module_id": 9,
        "from_instructor": true,
        "title": "HAHAHA",
        "description": "hahahaha",
        "thumbnail": { "type": "file", "kind": "word", "extension": "DOCX", "file_name": "TOS.docx" },
        "attachments_count": 1,
        "attachments": [
          {
            "id": "a1f34d94-3d00-44d9-b362-61a4d6c6e6fe",
            "original_name": "TOS.docx",
            "kind": "word",
            "label": "Word",
            "can_preview": false,
            "file_url": "https://host/media/module_attachments/files/...docx",
            "view_url": "https://host/api/instructor/guest/modules/2/attachments/a1f3.../download?inline=1",
            "download_url": "https://host/api/instructor/guest/modules/2/attachments/a1f3.../download"
          }
        ],
        "creator": { "id": 5, "name": "Instructor Dev", "initials": "ID", "avatar_url": null },
        "is_mine": true,
        "posted_by_label": "Posted by you",
        "view_count": 2,
        "created_at": "2026-12-07T15:36:27.000000Z",
        "created_at_diff": "22 hours ago"
      }
    ]
  },
  "meta": { "current_page": 1, "last_page": 1, "per_page": 20, "total": 2 }
}
```

### Building a module card

| Card part | Field | How to render |
|---|---|---|
| Thumbnail | `thumbnail.type = "image"` | Show `thumbnail.url`. If `thumbnail.is_video` is `true`, overlay a play icon |
| | `thumbnail.type = "file"` | Draw a file tile from `thumbnail.kind` + `thumbnail.extension` (e.g. blue **DOCX**) and `thumbnail.file_name` |
| | `thumbnail.type = "none"` | Plain placeholder (module has no files) |
| File count | `attachments_count` | Small badge on the thumbnail |
| Poster photo | `creator.avatar_url` | If `null`, show `creator.initials` in a circle |
| Poster line | `posted_by_label` | `"Posted by you"` when `is_mine` is `true`, otherwise the poster's name |
| Meta | `created_at_diff`, `view_count` | e.g. `22 hours ago · 2 views` |

Thumbnail priority: first image attachment → YouTube still from `video_url` → file tile → none.

`is_mine` is `true` when the signed-in user created the module, so an instructor in guest mode sees **Posted by you** on their own modules. Guest accounts always get `false`.

### 2. Open one module

```http
GET {base}/modules/{id}
```

Counts a view. Returns `data.module` (same fields as a list item) and `data.related` (up to 4 other modules of the same type). Returns `404` if the module is not visible to guests.

### 3. View or download a file

```http
GET {base}/modules/{id}/attachments/{attachmentId}/download?inline=1   ← preview in the viewer
GET {base}/modules/{id}/attachments/{attachmentId}/download            ← save with original name
```

Use the `view_url` / `download_url` from the payload instead of building these yourself. `attachmentId` is the attachment `id` (a UUID for instructor modules, `file` for Super Admin single-file modules). The response carries the real `Content-Type` (e.g. `image/png`, `application/pdf`).

For the file viewer:

| `kind` | Show with |
|---|---|
| `image` | Image view of `file_url` |
| `pdf` | PDF viewer / web view of `view_url` |
| `video` / `audio` | Media player on `file_url` |
| `text` | Web view of `view_url` |
| `word` · `sheet` · `slides` · `archive` · `other` (`can_preview: false`) | File tile + **Download** button (`download_url`) |

---

## Instructor: create and choose who can see it

Base path: `/api/instructor`  
Role: `instructor` or `instructor_admin`  
Only the instructor who owns the class can create, edit, or delete that class’s modules.

### Create (draft or full)

`POST /api/instructor/classes/{classId}/modules`

**Draft (recommended)**

```http
POST /api/instructor/classes/12/modules
Content-Type: application/json

{}
```

Default title: `Untitled Module`. Default audience: `student`. Students are **not** notified. Nobody except the instructor sees it yet.

**Full create**

```json
{
  "title": "Week 1 — Budgeting notes",
  "description": "Read the PDF before class.",
  "audience": "both"
}
```

`audience`: `student` | `guest` | `both`

Pick `guest` or `both` when guests should see the module. Guests then open it from `GET /api/guest/modules` using `guest_feed_id`.

Full create with a real title notifies the chosen audience.

### Save title, audience, and files

`PUT /api/instructor/modules/{id}`

Send `multipart/form-data` (or JSON when you are not uploading files):

| Field | Notes |
|---|---|
| `title` | Required. A real title publishes the module to the chosen audience |
| `description` | Optional |
| `audience` | Required. `student` · `guest` · `both` |
| `attachments[]` | One or more files, max 20 MB each |
| `attachment_file` | Single file (legacy) |
| `instruction_images[]` | Images, max 5 MB each |
| `attachments_to_remove[]` | Attachment ids to delete |

After save, the detail payload returns every uploaded file with `file_url`, `view_url`, and `download_url`.

### Other instructor routes

| Method | Path | Purpose |
|---|---|---|
| GET | `/api/instructor/classes/{classId}/modules` | List this class’s modules + view metrics |
| GET | `/api/instructor/modules/{id}` | Detail, all attachments, viewers, unviewed students |
| GET | `/api/instructor/modules/{id}/attachments/{attachmentId}/download` | Instructor preview / download (`?inline=1`) |
| DELETE | `/api/instructor/modules/{id}` | Delete module, files, and guest publication |

### Instructor detail highlights

```json
{
  "module": {
    "id": 55,
    "title": "Week 1 — Budgeting notes",
    "audience": "both",
    "audience_label": "Students & Guests",
    "for_students": true,
    "for_guests": true,
    "attachments_count": 2,
    "has_attachments": true,
    "attachments": [
      {
        "id": "9f1c...",
        "original_name": "week1.pdf",
        "kind": "pdf",
        "can_preview": true,
        "file_url": "https://example.test/media/module_attachments/files/module_....pdf",
        "view_url": "https://example.test/api/instructor/modules/55/attachments/9f1c.../download?inline=1",
        "download_url": "https://example.test/api/instructor/modules/55/attachments/9f1c.../download"
      }
    ]
  },
  "view_stats": {
    "total_views": 18,
    "unique_viewers": 12,
    "students": 40,
    "unviewed": 28,
    "view_rate": 30
  }
}
```

---

## Students: how they see modules and files

Role: `cbma_student`  
Only modules with audience `student` or `both`, in classes the student joined, and only after a real title is saved.

Dashboard `GET /api/student/dashboard` also returns `recent_modules[]` with the same attachment URLs.

### List

`GET /api/student/modules`  
`GET /api/student/modules?class_id=12`

```json
{
  "success": true,
  "data": {
    "selected_class_id": 12,
    "modules": [
      {
        "id": 55,
        "class_id": 12,
        "class_name": "BSBA 1A",
        "title": "Week 1 — Budgeting notes",
        "description_preview": "Read the PDF before class.",
        "viewed_by_me": false,
        "attachments_count": 2,
        "has_attachments": true,
        "attachments": [
          {
            "id": "9f1c...",
            "original_name": "week1.pdf",
            "kind": "pdf",
            "file_url": "https://example.test/media/module_attachments/files/module_....pdf",
            "view_url": "https://example.test/api/student/modules/55/attachments/9f1c.../download?inline=1",
            "download_url": "https://example.test/api/student/modules/55/attachments/9f1c.../download"
          }
        ]
      }
    ]
  }
}
```

The list already includes attachments. The student app can show file names and open files from the list **or** from the detail screen.

### Open module

`GET /api/student/classes/{classId}/modules/{moduleId}`

Adds `description`, marks `viewed_by_me: true`, and records the view for the instructor.

### Open / download file

`GET /api/student/modules/{moduleId}/attachments/{attachmentId}/download`  
`GET /api/student/modules/{moduleId}/attachments/{attachmentId}/download?inline=1`

Checks: student role, enrolled in the class, module visible to students, file exists.

Common errors:

| Status | Meaning |
|---|---|
| 403 | Not enrolled, or module is guest-only / still a draft |
| 404 | Module or attachment missing |

---

## Guests: how they see instructor modules and files

Role: `guest`  
Also allowed: instructors whose token is in **guest mode**.

When the instructor sets audience to `guest` or `both` and saves a real title, the server publishes the class module into the guest feed. The instructor can also preview that same feed after `POST /api/instructor/guest-mode/enter` via `GET /api/instructor/guest/modules`.

Guest **does not** use `/api/student/modules`. Guests use:

| Method | Path |
|---|---|
| GET | `/api/guest/modules` |
| GET | `/api/guest/modules/{id}` |
| GET | `/api/guest/modules/{id}/attachments/{attachmentId}/download` |
| GET | `/api/member/modules` (same feed; guests allowed) |
| GET | `/api/member/modules/{id}` |
| GET | `/api/member/modules/{id}/attachments/{attachmentId}/download` |

`{id}` here is the guest-feed id (`member_modules.id`). `class_module_id` on the payload is the instructor’s class module id.

Optional list filters: `?search=` `?type=text|file|image|video|all` `?per_page=`

### Guest show payload (instructor module)

```json
{
  "success": true,
  "data": {
    "module_role": "guest",
    "module": {
      "id": 12,
      "class_module_id": 55,
      "from_instructor": true,
      "title": "Week 1 — Budgeting notes",
      "description": "Read the PDF before class.",
      "viewable_by": ["guest"],
      "file_url": "https://example.test/media/module_attachments/files/module_....pdf",
      "attachments_count": 2,
      "has_attachments": true,
      "attachments": [
        {
          "id": "9f1c...",
          "original_name": "week1.pdf",
          "kind": "pdf",
          "file_url": "https://example.test/media/module_attachments/files/module_....pdf",
          "view_url": "https://example.test/api/guest/modules/12/attachments/9f1c.../download?inline=1",
          "download_url": "https://example.test/api/guest/modules/12/attachments/9f1c.../download"
        },
        {
          "id": "aa20...",
          "original_name": "diagram.png",
          "kind": "image",
          "file_url": "https://example.test/media/module_attachments/images/module_img_....png",
          "view_url": "https://example.test/api/guest/modules/12/attachments/aa20.../download?inline=1",
          "download_url": "https://example.test/api/guest/modules/12/attachments/aa20.../download"
        }
      ]
    }
  }
}
```

Previously the guest feed exposed only the first file. The guest app must render **`attachments[]`**, not only `file_url`. `file_url` remains the first file for older clients.

If the instructor later changes audience back to `student`, the guest publication is removed and guest show/download returns `404`.

Working / non-working / business keep their own Super Admin module feeds:

- `/api/working/modules`
- `/api/non-working/modules`
- `/api/business/modules`

Those feeds include attachment download routes for Super Admin files. Instructor class modules stay guest-only unless Super Admin published a separate member module to that role.

---

## Mobile UI checklist

1. Instructor **New module** → `POST .../modules` with `{}` → open detail by returned `id`.
2. On detail, set **Visible to**: Students / Guests / Students & Guests (`audience`).
3. Upload files with `PUT` `multipart/form-data` (`attachments[]`).
4. After a real title is saved, the chosen audience can see the module.
5. **Student app** → `GET /api/student/modules` → tap module → `GET /api/student/classes/{classId}/modules/{id}`.
6. Render `module.attachments[]`. Preview with `view_url` or `file_url`. Save with `download_url`.
7. **Guest app** → `GET /api/guest/modules` → `GET /api/guest/modules/{id}` → same attachment fields.
8. Do not hide files that are not images. PDFs, Word, sheets, and other types still have `download_url`.
9. Student dashboard recent modules already include attachment URLs.

---

## Auth / roles

| Caller | Can create modules | Can choose audience | Sees instructor class modules |
|---|---|---|---|
| Instructor who owns the class | Yes | Yes | Own modules, including drafts |
| Other instructor | No | No | No |
| Enrolled `cbma_student` | No | No | Audience `student` or `both` |
| Student not in the class | No | No | No |
| `guest` | No | No | Audience `guest` or `both` |
| Instructor in guest mode | No (as guest) | No | Guest-visible published modules |
| `working` / `non_working` / `business` | No | No | No, unless a Super Admin member module is published to that role |
