<?php

use App\Models\Family;
use App\Models\Member;
use App\Models\Task;
use App\Models\TaskImage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/*
 * Photos of tasks (#29): private storage, limits, metadata removed, cleanup.
 */

beforeEach(function () {
    Storage::fake('task-images');
});

/** A JPEG with an EXIF block (GPS-like text) and orientation 6 (rotate 90° clockwise). */
function jpegWithExif(int $width = 40, int $height = 20): UploadedFile
{
    $image = imagecreatetruecolor($width, $height);
    imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, imagecolorallocate($image, 200, 30, 30));
    ob_start();
    imagejpeg($image);
    $jpeg = (string) ob_get_clean();

    // Minimal EXIF APP1 segment: TIFF header (little endian), IFD0 with Orientation = 6 and an ImageDescription.
    $text = "GPS 53.6 10.0 Mustermann\0";
    $ifd = pack('v', 2)
        .pack('vvVvv', 0x0112, 3, 1, 6, 0)               // Orientation
        .pack('vvVV', 0x010E, 2, strlen($text), 38)       // ImageDescription, offset after IFD
        .pack('V', 0);
    $tiff = 'II'.pack('v', 42).pack('V', 8).$ifd.$text;
    $app1 = "Exif\0\0".$tiff;
    $segment = "\xFF\xE1".pack('n', strlen($app1) + 2).$app1;

    $path = tempnam(sys_get_temp_dir(), 'img');
    file_put_contents($path, substr($jpeg, 0, 2).$segment.substr($jpeg, 2));

    return new UploadedFile($path, 'IMG_0001.jpg', 'image/jpeg', null, true);
}

function taskOf(User $user): Task
{
    return Task::factory()->create(['family_id' => $user->member->family_id, 'created_by_id' => $user->member->id]);
}

it('stores a photo privately as WebP without metadata, upright and in the task', function () {
    $erika = parentUser();
    $task = taskOf($erika);
    $file = jpegWithExif();
    expect(file_get_contents($file->getRealPath()))->toContain('Mustermann');

    $response = $this->actingAs($erika)->post("/api/tasks/{$task->id}/images", ['image' => $file], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.width', 20)   // orientation 6 applied: 40×20 becomes 20×40
        ->assertJsonPath('data.height', 40);

    $image = TaskImage::findOrFail($response->json('data.id'));
    expect($image->path)->toBe("{$task->family_id}/{$task->id}/{$image->id}.webp");
    $stored = Storage::disk('task-images')->get($image->path);
    expect(substr($stored, 0, 4))->toBe('RIFF')
        ->and(substr($stored, 8, 4))->toBe('WEBP')
        ->and($stored)->not->toContain('Mustermann')
        ->and($stored)->not->toContain('Exif');

    // Not reachable as a public file.
    expect(file_exists(public_path('storage/'.$image->path)))->toBeFalse();

    $this->actingAs($erika)->getJson('/api/tasks')
        ->assertJsonPath('data.0.images.0.id', $image->id)
        ->assertJsonPath('data.0.images.0.url', route('api.task-images.show', [$task, $image]));
});

it('scales large photos down', function () {
    config(['familyos.task_images.max_side' => 50]);
    $erika = parentUser();
    $image = imagecreatetruecolor(400, 100);
    $path = tempnam(sys_get_temp_dir(), 'img');
    imagepng($image, $path);

    $this->actingAs($erika)->post('/api/tasks/'.taskOf($erika)->id.'/images', ['image' => new UploadedFile($path, 'a.png', 'image/png', null, true)], ['Accept' => 'application/json'])
        ->assertCreated()->assertJsonPath('data.width', 50)->assertJsonPath('data.height', 13);
});

it('shows photos only to members of the family', function () {
    $erika = parentUser();
    $task = taskOf($erika);
    $id = $this->actingAs($erika)->post("/api/tasks/{$task->id}/images", ['image' => jpegWithExif()], ['Accept' => 'application/json'])->json('data.id');

    $max = User::factory()->create();
    Member::factory()->child()->withUser($max)->create(['family_id' => $erika->member->family_id]);
    $this->actingAs($max)->get("/api/tasks/{$task->id}/images/{$id}")->assertOk()
        ->assertHeader('Content-Type', 'image/webp')
        ->assertHeader('Cache-Control', 'max-age=86400, private');
    $this->actingAs($max)->get("/tasks/{$task->id}/images/{$id}")->assertOk();

    $stranger = User::factory()->create();
    Member::factory()->withUser($stranger)->create();
    $this->actingAs($stranger)->get("/api/tasks/{$task->id}/images/{$id}")->assertNotFound();
    $this->actingAs($stranger)->get("/tasks/{$task->id}/images/{$id}")->assertNotFound();

    // Another task of the same family does not unlock it either.
    $other = taskOf($erika);
    $this->actingAs($erika)->get("/api/tasks/{$other->id}/images/{$id}")->assertNotFound();

    $this->app['auth']->forgetGuards();
    $this->flushSession();
    $this->getJson("/api/tasks/{$task->id}/images/{$id}")->assertUnauthorized();
    $this->get("/tasks/{$task->id}/images/{$id}")->assertRedirect('/login');
});

it('rejects files that are not photos, too large or too many', function () {
    $erika = parentUser();
    $task = taskOf($erika);
    $url = "/api/tasks/{$task->id}/images";

    $this->actingAs($erika)->post($url, ['image' => UploadedFile::fake()->create('evil.svg', 1, 'image/svg+xml')], ['Accept' => 'application/json'])
        ->assertJsonValidationErrors('image');
    $this->actingAs($erika)->post($url, ['image' => UploadedFile::fake()->createWithContent('fake.jpg', '<?php echo 1;')], ['Accept' => 'application/json'])
        ->assertJsonValidationErrors('image');
    $this->actingAs($erika)->post($url, ['image' => UploadedFile::fake()->create('big.jpg', 10241, 'image/jpeg')], ['Accept' => 'application/json'])
        ->assertJsonValidationErrors('image');
    $this->actingAs($erika)->post($url, [], ['Accept' => 'application/json'])->assertJsonValidationErrors('image');

    config(['familyos.task_images.max_per_task' => 1]);
    $this->actingAs($erika)->post($url, ['image' => jpegWithExif()], ['Accept' => 'application/json'])->assertCreated();
    $this->actingAs($erika)->post($url, ['image' => jpegWithExif()], ['Accept' => 'application/json'])->assertJsonValidationErrors('image');

    expect(TaskImage::count())->toBe(1)->and(Storage::disk('task-images')->allFiles())->toHaveCount(1);
});

it('treats a replayed upload as the same photo', function () {
    $erika = parentUser();
    $task = taskOf($erika);
    $id = (string) Str::uuid();

    $this->actingAs($erika)->post("/api/tasks/{$task->id}/images", ['id' => $id, 'image' => jpegWithExif()], ['Accept' => 'application/json'])->assertCreated();
    $this->actingAs($erika)->post("/api/tasks/{$task->id}/images", ['id' => $id, 'image' => jpegWithExif()], ['Accept' => 'application/json'])->assertOk();

    $this->actingAs($erika)->post('/api/tasks/'.taskOf($erika)->id.'/images', ['id' => $id, 'image' => jpegWithExif()], ['Accept' => 'application/json'])
        ->assertJsonValidationErrors('id');

    expect(TaskImage::count())->toBe(1);
});

it('lets only the creator and parents add or delete photos', function () {
    $erika = parentUser();
    $max = User::factory()->create();
    Member::factory()->child()->withUser($max)->create(['family_id' => $erika->member->family_id]);
    $moritz = User::factory()->create();
    Member::factory()->child()->withUser($moritz)->create(['family_id' => $erika->member->family_id]);
    $task = Task::factory()->create(['family_id' => $erika->member->family_id, 'created_by_id' => $max->member->id]);

    $this->actingAs($moritz)->post("/api/tasks/{$task->id}/images", ['image' => jpegWithExif()], ['Accept' => 'application/json'])->assertForbidden();
    $id = $this->actingAs($max)->post("/api/tasks/{$task->id}/images", ['image' => jpegWithExif()], ['Accept' => 'application/json'])->assertCreated()->json('data.id');
    $path = TaskImage::findOrFail($id)->path;

    $this->actingAs($moritz)->deleteJson("/api/tasks/{$task->id}/images/{$id}")->assertForbidden();
    $this->actingAs($erika)->deleteJson("/api/tasks/{$task->id}/images/{$id}")->assertNoContent();

    expect(TaskImage::count())->toBe(0);
    Storage::disk('task-images')->assertMissing($path);
});

it('removes the photos with their task and their family', function () {
    $erika = parentUser();
    $task = taskOf($erika);
    $this->actingAs($erika)->post("/api/tasks/{$task->id}/images", ['image' => jpegWithExif()], ['Accept' => 'application/json'])->assertCreated();
    $other = taskOf($erika);
    $this->actingAs($erika)->post("/api/tasks/{$other->id}/images", ['image' => jpegWithExif()], ['Accept' => 'application/json'])->assertCreated();
    $foreignFamily = Family::factory()->create();
    Storage::disk('task-images')->put("{$foreignFamily->id}/x/y.webp", 'keep');

    $this->actingAs($erika)->deleteJson("/api/tasks/{$task->id}")->assertNoContent();
    expect(TaskImage::where('task_id', $task->id)->count())->toBe(0)
        ->and(Storage::disk('task-images')->allFiles($task->family_id))->toHaveCount(1);

    Family::findOrFail($erika->member->family_id)->delete();
    expect(TaskImage::count())->toBe(0)
        ->and(Storage::disk('task-images')->allFiles($erika->member->family_id))->toBe([])
        ->and(Storage::disk('task-images')->exists("{$foreignFamily->id}/x/y.webp"))->toBeTrue();
});

it('works without JavaScript: photos with a new task, shown and deleted on the page', function () {
    $erika = parentUser();

    $this->actingAs($erika)->post('/tasks', ['title' => 'Pack the swimming bags', 'images' => [jpegWithExif(), jpegWithExif()]])
        ->assertRedirect(route('tasks.index'));

    $task = Task::where('title', 'Pack the swimming bags')->firstOrFail();
    expect($task->images)->toHaveCount(2);
    $image = $task->images->first();

    $this->actingAs($erika)->get('/tasks')->assertOk()
        ->assertSee(route('tasks.images.show', [$task, $image]), false)
        ->assertSee('enctype="multipart/form-data"', false);

    $this->actingAs($erika)->delete("/tasks/{$task->id}/images/{$image->id}")->assertRedirect(route('tasks.index'));
    expect($task->images()->count())->toBe(1);
});

it('answers malformed photo ids with 404', function () {
    $erika = parentUser();
    $task = taskOf($erika);

    $this->actingAs($erika)->get("/api/tasks/{$task->id}/images/1' OR '1'='1")->assertNotFound();
    $this->actingAs($erika)->get("/tasks/{$task->id}/images/..%2F..%2F.env")->assertNotFound();
});
