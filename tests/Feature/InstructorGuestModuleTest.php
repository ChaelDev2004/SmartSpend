<?php

namespace Tests\Feature;

use App\Models\ClassModule;
use App\Models\ClassRoom;
use App\Models\MemberModule;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InstructorGuestModuleTest extends TestCase
{
    /**
     * The full migration history is MySQL-only (SET FOREIGN_KEY_CHECKS…), so
     * build just the tables this flow touches. Module tables come from the
     * real migrations, including the new class-less guest module migration.
     */
    private function buildSchema(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role')->default('guest');
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('class_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instructor_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('join_code')->nullable();
            $table->string('course_code')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });
        Schema::create('class_student', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_room_id')->constrained('class_rooms')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        foreach ([
            '2026_02_03_190128_create_notifications_table.php',
            '2026_11_23_021900_create_class_modules_table.php',
            '2026_11_23_023500_create_class_module_views_table.php',
            '2026_11_24_001200_create_member_modules_table.php',
            '2026_12_01_040600_add_audience_to_class_modules_table.php',
            '2026_12_09_000000_allow_classless_guest_modules.php',
            '2026_12_09_000100_cascade_guest_publications_on_module_delete.php',
        ] as $file) {
            (require database_path('migrations/'.$file))->up();
        }
    }

    private function makeUser(string $role): User
    {
        static $n = 0;
        $n++;
        $user = new User();
        $user->forceFill([
            'name' => ucfirst($role).' '.$n,
            'email' => "{$role}{$n}@example.test",
            'password' => 'x',
            'role' => $role,
        ])->save();

        return $user->fresh();
    }

    private function makeClass(User $instructor): ClassRoom
    {
        return ClassRoom::create([
            'instructor_id' => $instructor->id,
            'name' => 'Budgeting 101',
            'join_code' => 'JOIN'.$instructor->id,
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildSchema();
        Storage::fake('public');
    }

    public function test_guest_module_is_created_without_a_class_and_published_to_the_member_feed(): void
    {
        $instructor = $this->makeUser('instructor');
        $guest = $this->makeUser('guest');
        Sanctum::actingAs($instructor);

        $response = $this->post('/api/instructor/guest-modules', [
            'title' => 'Saving basics',
            'description' => 'Intro for guests',
            'attachments' => [UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')],
            'instruction_images' => [UploadedFile::fake()->image('step1.png')],
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.is_draft', false)
            ->assertJsonPath('data.module.audience', 'guest')
            ->assertJsonPath('data.module.class_id', null)
            ->assertJsonPath('data.module.has_class', false)
            ->assertJsonPath('data.module.guest_can_see', true)
            ->assertJsonPath('data.module.attachments_count', 2);

        $moduleId = $response->json('data.module.id');
        $feedId = $response->json('data.guest_feed_id');
        $this->assertNotNull($feedId);
        $this->assertNotSame($moduleId, null);
        $this->assertSame($feedId, $response->json('data.module.guest_feed_id'));

        $module = ClassModule::findOrFail($moduleId);
        $this->assertNull($module->class_id);
        $this->assertSame($instructor->id, (int) $module->instructor_id);
        $this->assertSame($moduleId, (int) MemberModule::findOrFail($feedId)->class_module_id);

        // Guests are notified once, on publish.
        $this->assertSame(1, DB::table('notifications')
            ->where('notifiable_id', $guest->id)->where('type', 'new_module')->count());

        // Guest sees it in the feed and opens it by guest_feed_id.
        Sanctum::actingAs($guest);
        $feed = $this->getJson('/api/member/modules')->assertOk();
        $this->assertContains($feedId, collect($feed->json('data'))->flatten()->all());
        $this->getJson("/api/member/modules/{$feedId}")->assertOk();

        $attachmentId = $module->attachments[0]['id'];
        $this->get("/api/member/modules/{$feedId}/attachments/{$attachmentId}/download")->assertOk();
    }

    public function test_guest_module_rejects_a_class_id(): void
    {
        $instructor = $this->makeUser('instructor');
        $class = $this->makeClass($instructor);
        Sanctum::actingAs($instructor);

        $this->postJson('/api/instructor/guest-modules', [
            'title' => 'Sneaky',
            'class_id' => $class->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('class_id');

        $this->postJson('/api/instructor/guest-modules', [
            'title' => 'Sneaky',
            'audience' => 'student',
        ])->assertUnprocessable()->assertJsonValidationErrors('audience');

        $this->assertSame(0, ClassModule::count());
    }

    public function test_guest_draft_is_hidden_and_does_not_notify(): void
    {
        $instructor = $this->makeUser('instructor');
        $this->makeUser('guest');
        Sanctum::actingAs($instructor);

        $this->postJson('/api/instructor/guest-modules', [])
            ->assertCreated()
            ->assertJsonPath('data.is_draft', true)
            ->assertJsonPath('data.guest_feed_id', null);

        $this->assertSame(0, MemberModule::count());
        $this->assertSame(0, DB::table('notifications')->count());
    }

    public function test_classless_module_cannot_switch_to_student_audience_but_can_be_edited(): void
    {
        $instructor = $this->makeUser('instructor');
        Sanctum::actingAs($instructor);

        $id = $this->postJson('/api/instructor/guest-modules', ['title' => 'Guest only'])
            ->json('data.module.id');

        $this->putJson("/api/instructor/modules/{$id}", ['title' => 'Guest only', 'audience' => 'both'])
            ->assertUnprocessable();

        $this->putJson("/api/instructor/modules/{$id}", ['title' => 'Renamed', 'audience' => 'guest'])
            ->assertOk()
            ->assertJsonPath('data.module.title', 'Renamed');
        $this->assertSame('Renamed', MemberModule::where('class_module_id', $id)->value('title'));

        $this->getJson("/api/instructor/modules/{$id}")
            ->assertOk()
            ->assertJsonPath('data.view_stats.students', 0);

        $this->getJson('/api/instructor/guest-modules')
            ->assertOk()
            ->assertJsonPath('data.modules.0.id', $id);
    }

    public function test_other_instructors_cannot_touch_a_guest_module(): void
    {
        $owner = $this->makeUser('instructor');
        Sanctum::actingAs($owner);
        $id = $this->postJson('/api/instructor/guest-modules', ['title' => 'Mine'])->json('data.module.id');

        Sanctum::actingAs($this->makeUser('instructor'));
        $this->getJson("/api/instructor/modules/{$id}")->assertForbidden();
        $this->putJson("/api/instructor/modules/{$id}", ['title' => 'x', 'audience' => 'guest'])->assertForbidden();
        $this->deleteJson("/api/instructor/modules/{$id}")->assertForbidden();
        $this->getJson('/api/instructor/guest-modules')->assertOk()->assertJsonPath('data.modules', []);
    }

    public function test_student_module_still_requires_an_owned_class_and_notifies_students(): void
    {
        $instructor = $this->makeUser('instructor');
        $class = $this->makeClass($instructor);
        $student = $this->makeUser('student');
        DB::table('class_student')->insert(['class_room_id' => $class->id, 'student_id' => $student->id]);
        Sanctum::actingAs($instructor);

        $response = $this->post("/api/instructor/classes/{$class->id}/modules", [
            'title' => 'Week 1',
            'audience' => 'student',
            'attachments' => [UploadedFile::fake()->create('week1.pdf', 10, 'application/pdf')],
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.module.class_id', $class->id)
            ->assertJsonPath('data.module.audience', 'student')
            ->assertJsonPath('data.module.attachments_count', 1)
            ->assertJsonPath('data.notified_students', 1)
            ->assertJsonPath('data.guest_feed_id', null);

        $this->assertSame($instructor->id, (int) ClassModule::first()->instructor_id);

        Sanctum::actingAs($this->makeUser('instructor'));
        $this->postJson("/api/instructor/classes/{$class->id}/modules", ['title' => 'Nope'])
            ->assertForbidden();
    }
    private function publishGuestModule(User $instructor, string $title = 'Guest lesson'): array
    {
        Sanctum::actingAs($instructor);
        $response = $this->post('/api/instructor/guest-modules', [
            'title' => $title,
            'description' => 'Full description for guests',
            'attachments' => [UploadedFile::fake()->create('notes.pdf', 12, 'application/pdf')],
            'instruction_images' => [UploadedFile::fake()->image('step1.png')],
        ], ['Accept' => 'application/json'])->assertCreated();

        return [(int) $response->json('data.module.id'), (int) $response->json('data.guest_feed_id')];
    }

    public function test_member_feed_shows_guest_modules_newest_first_with_card_fields(): void
    {
        $instructor = $this->makeUser('instructor');
        [, $olderFeed] = $this->publishGuestModule($instructor, 'Older');
        MemberModule::whereKey($olderFeed)->update(['created_at' => now()->subDay()]);
        [, $newerFeed] = $this->publishGuestModule($instructor, 'Newer');

        // A student-only class module must never reach the guest feed.
        $class = $this->makeClass($instructor);
        $this->postJson("/api/instructor/classes/{$class->id}/modules", [
            'title' => 'Students only', 'audience' => 'student',
        ])->assertCreated();

        Sanctum::actingAs($this->makeUser('guest'));
        $feed = $this->getJson('/api/member/modules')->assertOk();
        $modules = $feed->json('data.modules');

        $this->assertSame([$newerFeed, $olderFeed], array_column($modules, 'guest_feed_id'));
        $this->assertSame([$newerFeed, $olderFeed], array_column($modules, 'id'));
        $first = $modules[0];
        $this->assertSame('Newer', $first['title']);
        $this->assertSame('Full description for guests', $first['description']);
        $this->assertSame($instructor->name, $first['created_by_name']);
        $this->assertNotNull($first['created_at']);
        $this->assertTrue($first['has_attachments']);
        $this->assertSame(2, $first['attachments_count']);
        $this->assertSame('image', $first['thumbnail']['type']);
        $this->assertNotEmpty(collect($first['attachments'])->firstWhere('kind', 'image'));
        $pdf = collect($first['attachments'])->firstWhere('file_type', 'pdf');
        $this->assertEqualsWithDelta(12.0, (float) $pdf['size_kb'], 0.01);
        $this->assertSame(12 * 1024, $pdf['size_bytes']);
        foreach ($first['attachments'] as $att) {
            $this->assertStringContainsString("/api/member/modules/{$newerFeed}/attachments/", $att['download_url']);
        }
    }

    public function test_details_resolve_by_guest_feed_id_not_class_module_id(): void
    {
        $instructor = $this->makeUser('instructor');
        [$moduleId, $feedId] = $this->publishGuestModule($instructor);
        // Shift the feed id away from the class module id so a mix-up shows.
        MemberModule::whereKey($feedId)->update(['id' => $feedId + 100]);
        $feedId += 100;

        Sanctum::actingAs($this->makeUser('guest'));
        $this->getJson("/api/member/modules/{$feedId}")
            ->assertOk()
            ->assertJsonPath('data.module.guest_feed_id', $feedId)
            ->assertJsonPath('data.module.class_module_id', $moduleId)
            ->assertJsonPath('data.module.attachments_count', 2);
        $this->getJson("/api/member/modules/{$moduleId}")->assertNotFound();
    }

    public function test_attachment_download_is_limited_to_guests(): void
    {
        $instructor = $this->makeUser('instructor');
        [$moduleId, $feedId] = $this->publishGuestModule($instructor);
        $attachmentId = ClassModule::find($moduleId)->attachments[0]['id'];
        $url = "/api/member/modules/{$feedId}/attachments/{$attachmentId}/download";

        Sanctum::actingAs($this->makeUser('guest'));
        $this->get($url)->assertOk();
        $this->getJson("/api/member/modules/{$feedId}/attachments/nope/download")->assertNotFound();

        // Working / non-working accounts use the guest dashboard, so — like an
        // instructor in guest mode — they see guest modules and are labelled Guest.
        foreach (['working', 'non_working'] as $role) {
            Sanctum::actingAs($this->makeUser($role));
            $this->get($url)->assertOk();
            $this->getJson("/api/member/modules/{$feedId}")->assertOk();
            $feed = $this->getJson('/api/member/modules')->assertOk();
            $this->assertSame([$feedId], array_column($feed->json('data.modules'), 'id'));
            $feed->assertJsonPath('data.module_role', 'guest')
                ->assertJsonPath('data.module_label', 'Guest');
        }

        // Business accounts are not guests.
        Sanctum::actingAs($this->makeUser('business'));
        $this->getJson("/api/member/modules/{$feedId}")->assertNotFound();
        $this->assertSame([], $this->getJson('/api/member/modules')->json('data.modules'));

        Sanctum::actingAs($this->makeUser('student'));
        $this->getJson($url)->assertForbidden();
    }

    public function test_deleted_or_unpublished_modules_leave_the_guest_feed(): void
    {
        $instructor = $this->makeUser('instructor');
        [$deletedId, $deletedFeed] = $this->publishGuestModule($instructor, 'To delete');

        // Class module shared with guests, then the whole class is deleted.
        $class = $this->makeClass($instructor);
        $classFeed = $this->postJson("/api/instructor/classes/{$class->id}/modules", [
            'title' => 'Shared', 'audience' => 'both',
        ])->assertCreated()->json('data.guest_feed_id');
        $this->assertNotNull($classFeed);

        // Unpublish by switching a class module back to students only.
        $switchId = $this->postJson("/api/instructor/classes/{$class->id}/modules", [
            'title' => 'Switch', 'audience' => 'both',
        ])->json('data.module.id');
        $this->putJson("/api/instructor/modules/{$switchId}", ['title' => 'Switch', 'audience' => 'student'])->assertOk();
        $this->assertSame(0, MemberModule::where('class_module_id', $switchId)->count());

        $this->deleteJson("/api/instructor/modules/{$deletedId}")->assertOk();
        $this->assertNull(MemberModule::find($deletedFeed));

        ClassRoom::find($class->id)->delete();
        $this->assertNull(MemberModule::find($classFeed));

        Sanctum::actingAs($this->makeUser('guest'));
        $this->assertSame([], $this->getJson('/api/member/modules')->json('data.modules'));
        $this->getJson("/api/member/modules/{$deletedFeed}")->assertNotFound();
    }

    public function test_updates_never_duplicate_the_guest_publication(): void
    {
        $instructor = $this->makeUser('instructor');
        [$moduleId, $feedId] = $this->publishGuestModule($instructor);

        foreach (['One', 'Two', 'Three'] as $title) {
            $this->putJson("/api/instructor/modules/{$moduleId}", ['title' => $title, 'audience' => 'guest'])->assertOk();
        }

        $this->assertSame(1, MemberModule::where('class_module_id', $moduleId)->count());
        $this->assertSame($feedId, (int) MemberModule::where('class_module_id', $moduleId)->value('id'));
        $this->assertSame('Three', MemberModule::find($feedId)->title);
    }

    public function test_guest_notification_carries_the_guest_feed_id(): void
    {
        $instructor = $this->makeUser('instructor');
        $guest = $this->makeUser('guest');
        [$moduleId, $feedId] = $this->publishGuestModule($instructor);

        $row = DB::table('notifications')->where('notifiable_id', $guest->id)->where('type', 'new_module')->first();
        $data = json_decode($row->data, true);
        $this->assertSame($feedId, (int) $data['guest_feed_id']);
        $this->assertSame($moduleId, (int) $data['class_module_id']);
    }
    /** Path part of an absolute API url, for the test client. */
    private function apiPath(string $url): string
    {
        return (string) parse_url($url, PHP_URL_PATH);
    }

    public function test_every_instructor_attachment_is_downloadable_by_the_guest_from_the_feed(): void
    {
        $instructor = $this->makeUser('instructor');
        [, $feedId] = $this->publishGuestModule($instructor);

        Sanctum::actingAs($this->makeUser('guest'));
        $item = collect($this->getJson('/api/member/modules')->json('data.modules'))
            ->firstWhere('guest_feed_id', $feedId);

        $this->assertCount(2, $item['attachments']);
        $names = array_column($item['attachments'], 'original_name');
        sort($names);
        $this->assertSame(['notes.pdf', 'step1.png'], $names);

        foreach ($item['attachments'] as $att) {
            $this->assertNotEmpty($att['id']);
            // Download (attachment) and in-app preview (inline) both work.
            $download = $this->get($this->apiPath($att['download_url']));
            $download->assertOk();
            $this->assertStringContainsString('attachment', (string) $download->headers->get('Content-Disposition'));

            $inline = $this->get($this->apiPath($att['download_url']).'?inline=1');
            $inline->assertOk();
            $this->assertStringContainsString('inline', (string) $inline->headers->get('Content-Disposition'));
        }

        $image = collect($item['attachments'])->firstWhere('kind', 'image');
        $this->get($this->apiPath($image['download_url']).'?inline=1')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        // Details endpoint returns the same files.
        $detail = $this->getJson("/api/member/modules/{$feedId}")->json('data.module.attachments');
        $this->assertSame(
            array_column($item['attachments'], 'id'),
            array_column($detail, 'id')
        );
    }

    public function test_files_added_or_removed_later_follow_into_the_guest_feed(): void
    {
        $instructor = $this->makeUser('instructor');
        [$moduleId, $feedId] = $this->publishGuestModule($instructor);
        $removeId = ClassModule::find($moduleId)->attachments[0]['id'];

        // Instructor edits: adds a file (multipart POST + _method=PUT, as the
        // app sends it) and removes the original PDF.
        $this->post("/api/instructor/modules/{$moduleId}", [
            '_method' => 'PUT',
            'title' => 'Guest lesson',
            'audience' => 'guest',
            'attachments' => [UploadedFile::fake()->create('budget.xlsx', 8, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')],
            'attachments_to_remove' => [$removeId],
        ], ['Accept' => 'application/json'])->assertOk();

        Sanctum::actingAs($this->makeUser('guest'));
        $atts = $this->getJson("/api/member/modules/{$feedId}")->json('data.module.attachments');
        $names = array_column($atts, 'original_name');
        sort($names);
        $this->assertSame(['budget.xlsx', 'step1.png'], $names);

        $xlsx = collect($atts)->firstWhere('original_name', 'budget.xlsx');
        $this->get($this->apiPath($xlsx['download_url']))->assertOk();
        $this->getJson("/api/member/modules/{$feedId}/attachments/{$removeId}/download")->assertNotFound();
    }
}
