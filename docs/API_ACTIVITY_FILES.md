# Activity & submission files API

How instructors and students open the files attached to activities and to student submissions.

Auth: `Authorization: Bearer {sanctum_token}` · `Accept: application/json`

---

## Instructor

Base path: `/api/instructor` · Role: `instructor` or `instructor_admin`

These routes stream the file itself.

| What | Route |
|---|---|
| Activity attachment (posted by the instructor) | `GET /activities/{activityId}/attachments/{attachmentId}/download` |
| Student's main submitted file | `GET /activities/{activityId}/submissions/{submissionId}/download` |
| One submission attachment | `GET /activities/{activityId}/submissions/{submissionId}/attachments/{attachmentId}/download` |

Add `?inline=1` to view in the app (correct `Content-Type`, `Content-Disposition: inline`). Leave it off to download with the original file name. `Range` requests are supported (HTTP 206) for video and PDF seeking.

**Archived classes.** The instructor who owns the class can still open its activities, submissions and files after the class is archived. These used to fail with HTTP 500 (`Attempt to read property "instructor_id" on null`).

| Response | When |
|---|---|
| `200` + file | Owner of the activity's class (active **or archived**) |
| `403 {"success":false,"message":"Unauthorized access."}` | Any other instructor |
| `404` | Unknown submission, attachment, or file missing on disk |

---

## Student

Base path: `/api/student` · Role: `cbma_student`

Each route has three modes:

| Mode | Request | Response |
|---|---|---|
| File info (default) | `GET …/download` | JSON below |
| View in app | `GET …/download?inline=1` | The file, inline |
| Save to device | `GET …/download?download=1` | The file, as attachment |

| What | Route | Who |
|---|---|---|
| Activity attachment | `GET /activities/{activityId}/attachments/{attachmentId}/download` | Students enrolled in the activity's class |
| Own submission attachment | `GET /submissions/{submissionId}/attachments/{attachmentId}/download` | The student who submitted |
| Own main submitted file | `GET /submissions/{submissionId}/attachments/file/download` | The student who submitted |

`{attachmentId}` is the attachment `id` (UUID). For older data without ids, the attachment's position (`0`, `1`, …) also works.

### File info response

```json
{
  "success": true,
  "data": {
    "id": "43782f2c-c752-4123-b41a-ec617b1dd571",
    "original_name": "gpu.jpg",
    "kind": "image",
    "label": "Image",
    "mime_type": "image/jpeg",
    "file_type": "jpg",
    "size": 140.08,
    "can_preview": true,
    "file_url": "https://host/media/submission_attachments/submission_1789672493_mUK3lEGO6y.jpg",
    "view_url": "https://host/api/student/submissions/3/attachments/43782f2c-…/download?inline=1",
    "download_url": "https://host/api/student/submissions/3/attachments/43782f2c-…/download?download=1",
    "url": "https://host/media/submission_attachments/submission_1789672493_mUK3lEGO6y.jpg",
    "type": "image/jpeg"
  }
}
```

| Field | Use |
|---|---|
| `kind` / `can_preview` | Pick the viewer: `image`, `pdf`, `video`, `audio`, `text` preview in-app; `word`, `sheet`, `slides`, `archive`, `other` show a file tile + Download |
| `view_url` | Open in the viewer (authenticated) |
| `download_url` | Save to device (authenticated) |
| `file_url` | Direct `/media/...` link (no token needed) |
| `url`, `original_name`, `type`, `size` | Unchanged fields kept for existing app versions. `url` now uses `/media/...` (the old `/storage/...` link could 404 on the server) |

### Errors

| Response | When |
|---|---|
| `403 "This class is no longer available."` | The activity's class was archived |
| `403 "Unauthorized"` | Not enrolled in the class, or not your submission |
| `404 "Attachment not found"` | Unknown `attachmentId` |
| `404 "File not found"` | Record exists but the file is missing on disk |
