# Copilot Instructions for Soft UI Dashboard TALL

## Project Overview

**Soft UI Dashboard TALL** is a Laravel 11 + Livewire 3 + Tailwind CSS educational management system built on the TALL stack. It supports multiple user roles (super_admin, instructor_admin, cbma_student, franchising_admin, sub_admin, working, non_working, guest) with role-based access control via custom middleware.

Key domains: User management, classroom management, attendance tracking via QR codes, activity submissions, document library, event management, and content/announcements.

---

## Architecture & Data Flow

### Role-Based System (Custom Implementation)

**Location**: [app/Models/User.php](app/Models/User.php#L18-L28)

- Roles stored as string in `users.role` column (not using Spatie permissions)
- Supported roles: `admin`, `cbma_student`, `instructor_admin`, `super_admin`, `guest`, `working`, `non_working`, `franchising_admin`, `sub_admin`
- Check roles via `$user->hasRole('role_name')` method
- All routes protected by `middleware(['auth', 'role:role_name'])`

**Example**: SuperAdminController uses `$this->middleware(['auth', 'role:super_admin'])`

### Multi-User Dashboard Architecture

The system has **role-specific dashboards** with different views/permissions:
- **SuperAdmin**: User management, role assignment, system oversight
- **Instructor**: Class management, activity creation, attendance via QR codes
- **Student**: Class enrollment, activity submissions, document access
- **SubAdmin/FranchisingAdmin**: Content moderation, specialized reports

Each role has dedicated controller and view directories: `instructor/`, `student/`, `superadmin/`, `subAdmin/`

### Document Access Control Pattern

**Location**: [app/Http/Controllers/DocumentController.php](app/Http/Controllers/DocumentController.php#L18-L49)

Documents use **JSON column** `viewable_by` to store role-based permissions:
```php
// Check access via isViewableBy() or manual whereJsonContains()
$query->whereJsonContains('viewable_by', $userRole)
      ->orWhereJsonContains('viewable_by', 'all')
```

Permissions checked in order:
1. Super_admin/admin → full access
2. Published & not expired
3. User role in `viewable_by` array

---

## Development Workflows

### Local Setup
```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed  # Creates tables + default admin@softui.com (password: secret)
php artisan storage:link    # Required for file uploads
npm install && npm run dev  # Vite development server
```

### Running Tests
```bash
php artisan test  # Runs all tests in tests/Feature and tests/Unit
# Or with PHPUnit directly:
./vendor/bin/phpunit
```

**Test Configuration**: [phpunit.xml](phpunit.xml) - Uses standard Laravel test suite with separate Feature/Unit directories

### Asset Building
- **Development**: `npm run dev` (Vite watch mode)
- **Production**: `npm run build` (Vite bundle with minification)
- **CSS**: Tailwind JIT compiled from `**/*.blade.php`, `resources/**/*.{js,vue}`
- **JS**: Entry point is `resources/js/app.js`, compiled via Laravel Vite plugin

---

## Code Patterns & Conventions

### Controllers & Request Validation

**Pattern**: Heavy use of `Illuminate\Validation\Rule` for dynamic rules with `unique:table` checks

```php
// From SuperAdminController::storeUser()
$rules = [
    'email' => 'required|email|unique:users',  // Standard
    'role' => 'required|in:cbma_student,instructor_admin,super_admin',
    'student_id' => 'nullable|unique:users',  // Role-dependent
];
```

**Auto-ID Generation**: Student IDs auto-generated as `{year}{sequential}` (e.g., 20240001) if not provided.

### Livewire Components

Located in `app/Http/Livewire/` with simple render pattern:
```php
class Dashboard extends Component {
    public function render() { return view('livewire.dashboard'); }
}
```

**Key Livewire routes**: Dashboard, Profile, Billing, Tables, Authentication (Login, Register, ForgotPassword, ResetPassword)

### Mail & Notifications

**Mailable Classes**: Located in `app/Mail/`
- `SendUserCredentials.php`: Sends new user login details
- `FranchiseApplicationStatus.php`: Application status updates

Used in controllers via `Mail::to($user->email)->send(new MailableClass())`

### Model Relationships

**Key Relationships**:
- `User` → `hasMany(Attendance)`, `belongsToMany(ClassRoom)` via pivot `class_student`
- `ClassRoom` → `belongsToMany(User)`, `hasMany(Activity)`
- `Activity` → `belongsTo(ClassRoom)`, `hasMany(ActivitySubmission)`
- `Document` → Custom `viewable_by` JSON column for role-based access

All models in `app/Models/` follow Laravel naming convention (singular, PascalCase).

---

## Critical Integration Points

### QR Code Generation & Scanning

**Library**: `simplesoftwareio/simple-qrcode` (v4.2+)

Used for:
1. **User QR codes** (attendance authentication) - stored in `public/qr/`
2. **Classroom QR codes** (attendance validation)

**Storage**: Files stored via Laravel `Storage::disk('public')` with symlink to `public/storage/`

### File Upload & Storage

**Key Controller Method**: `DocumentController` handles:
- PDF/document uploads → stored in storage bucket
- Download tracking via `DocumentDownload` model (audit trail)
- View tracking via `DocumentView` model (analytics)

### Email Configuration

**Location**: `.env` must set:
- `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`

**Usage**: Credentials sent via `SendUserCredentials` mailable on user creation.

---

## Database Schema Highlights

### Key Migrations (Recent)

- `2026_01_25_*_create_documents_table.php`: Document management with `viewable_by` JSON, `is_published`, `expires_at`
- `2026_01_12_*_create_contents_table.php`: Content with `type` and `category` fields
- `2026_01_05_*_create_activities_table.php`: Instructor activities with `class_id` reference
- `2026_01_01_*_create_class_rooms_table.php`: ClassRoom with `qr_code_path` for attendance
- `2025_12_27_*_create_attendances_table.php`: Attendance tracking with `scanned_by` field (auditing)

### Important Columns

- **Users**: `role`, `student_id` (auto-generated), `profile_image`, `qr_code_path`, `is_active`
- **Documents**: `viewable_by` (JSON array of roles), `is_published`, `is_expired`, `expires_at`
- **Activities**: `class_id`, `attachments` (JSON for file storage)

---

## Common Tasks

### Adding a New Role

1. Add role constant to `User::ROLES` array
2. Create middleware check: `middleware(['auth', 'role:new_role'])`
3. Add role validation in `Rule::in()` rules
4. Create controller/views in new role-specific directory
5. Update document/content access rules via JSON `whereJsonContains()`

### Creating User-Facing Forms

- Use **Livewire** for interactive forms with real-time validation
- Use **Blade views** with `@livewire()` directive in layouts
- Validation via Livewire `#[Validate]` rules or controller `$request->validate()`

### Handling File Uploads

```php
// Typical pattern in DocumentController
$file = $request->file('document');
$path = $file->store('documents', 'public');  // stores in storage/app/public/documents/
// Reference as: Storage::url($path) or asset('storage/' . $path)
```

### Role-Based View Access

```blade
@if(Auth::user()->hasRole('super_admin'))
    {{-- Super admin content --}}
@elseif(Auth::user()->hasRole('instructor_admin'))
    {{-- Instructor content --}}
@endif
```

Or use **middleware** on routes for cleaner separation.

---

## Important Notes

- **No Spatie Permissions**: This project uses a simpler custom role system (string column, not many-to-many)
- **Blade-First Views**: Templates are Blade (`.blade.php`), not Vue SPA
- **Tailwind JIT**: Uses JIT mode; always ensure new classes are in scanned paths
- **Database Seeding**: Run `php artisan migrate --seed` for test data + default admin account
- **Storage Symlink Required**: Run `php artisan storage:link` after deployment
- **Email Testing**: PHPUnit env sets `MAIL_MAILER=array` for testing without SMTP

---

## Quick Reference: Key Directories

- **Controllers**: `app/Http/Controllers/` + role subdirs (`instructor/`, `student/`, etc.)
- **Livewire**: `app/Http/Livewire/` + `Auth/` subdir
- **Models**: `app/Models/` (17 core models)
- **Views**: `resources/views/` + role subdirs + `components/`, `layouts/`
- **Routes**: `routes/web.php` (739 lines, role-grouped)
- **CSS**: `resources/css/app.css` (Tailwind entry)
- **Migrations**: `database/migrations/` (45+ recent migrations)
