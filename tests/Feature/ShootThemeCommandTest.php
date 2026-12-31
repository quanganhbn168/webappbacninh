<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Process\Factory;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\TestCase;

/** The pictures of a design come from its demo and go into the media library without anybody opening the admin. */
class ShootThemeCommandTest extends TestCase
{
    private string $out;

    protected function setUp(): void
    {
        parent::setUp();
        $this->out = storage_path('framework/testing/shots-'.Str::lower(Str::random(8)));
        // The browser itself is left out: it leaves two pictures of the size of its screens.
        Process::fake(function (PendingProcess $process) {
            foreach (['computer' => [1440, 900], 'phone' => [780, 1788]] as $screen => [$width, $height]) {
                imagepng(imagecreatetruecolor($width, $height), last($process->command)."/{$screen}.png");
            }

            return Process::result();
        });
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->out);
        parent::tearDown();
    }

    public function test_both_pictures_have_the_shape_of_the_catalog(): void
    {
        $this->artisan('themes:shoot', ['url' => 'https://xe.webappbacninh.vn', '--out' => $this->out])->assertSuccessful();

        $this->assertSame([1200, 750, IMAGETYPE_WEBP], array_slice((array) getimagesize("{$this->out}/mau-xe-may-tinh.webp"), 0, 3));
        $this->assertSame([480, 1100, IMAGETYPE_WEBP], array_slice((array) getimagesize("{$this->out}/mau-xe-dien-thoai.webp"), 0, 3));
    }

    public function test_they_are_sent_with_a_description_and_their_numbers_come_back(): void
    {
        Http::fake(['*' => Http::sequence()->push(['media_id' => 71], 201)->push(['media_id' => 72], 201)]);

        $this->artisan('themes:shoot', ['url' => 'https://xe.webappbacninh.vn', '--out' => $this->out, '--alt' => 'Showroom ô tô', '--to' => 'https://app.test/gui?signature=x'])
            ->expectsOutputToContain('computer: media_id 71')->expectsOutputToContain('phone: media_id 72')->assertSuccessful();

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://app.test/gui?signature=x'
            && $request->hasFile('file', filename: 'mau-xe-may-tinh.webp') && str_contains($request->body(), 'Mẫu website Showroom ô tô trên máy tính'));
    }

    public function test_a_refused_picture_or_a_demo_that_does_not_open_is_told(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Link đã hết hạn'], 403)]);
        $this->artisan('themes:shoot', ['url' => 'https://xe.webappbacninh.vn', '--out' => $this->out, '--alt' => 'X', '--to' => 'https://app.test/gui'])
            ->expectsOutputToContain('Link đã hết hạn')->assertFailed();
        $this->artisan('themes:shoot', ['url' => 'https://xe.webappbacninh.vn', '--to' => 'https://app.test/gui'])->assertFailed();
        $this->artisan('themes:shoot', ['url' => 'xe'])->assertFailed();

        Process::swap(new Factory);
        Process::fake(['*' => Process::result(errorOutput: 'https://xe.webappbacninh.vn trả lỗi 502', exitCode: 1)]);
        $this->artisan('themes:shoot', ['url' => 'https://xe.webappbacninh.vn', '--out' => $this->out])->expectsOutputToContain('trả lỗi 502')->assertFailed();
    }
}
