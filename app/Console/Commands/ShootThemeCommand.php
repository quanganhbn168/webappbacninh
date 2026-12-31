<?php

namespace App\Console\Commands;

use App\Domain\Media\Actions\ShootWebsite;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The pictures of a design in the catalog, taken from its demo. With --to they go straight into the media
 * library of the site through the link SEO Factory gives, and the numbers to fill in come back.
 */
class ShootThemeCommand extends Command
{
    protected $signature = 'themes:shoot
        {url : Địa chỉ web chạy thử, ví dụ https://linh-kien.webappbacninh.vn}
        {--name= : Tên file không dấu; bỏ trống thì lấy theo tên miền}
        {--alt= : Tên mẫu, dùng để tả ảnh; cần khi gửi}
        {--out= : Thư mục để ảnh; bỏ trống thì để ở storage/app/theme-shots}
        {--to= : Link gửi ảnh lấy từ send_pictures của get-site-content}';

    protected $description = 'Chụp đầu trang chủ của một web chạy thử trên máy tính và điện thoại, cho Kho giao diện';

    public function handle(ShootWebsite $shoot): int
    {
        $url = (string) $this->argument('url');
        $about = trim((string) $this->option('alt'));
        $to = (string) $this->option('to');

        if (filter_var($url, FILTER_VALIDATE_URL) === false || ! in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)) {
            $this->error('Cần một địa chỉ đầy đủ, ví dụ https://linh-kien.webappbacninh.vn');

            return self::FAILURE;
        }
        if ($to !== '' && $about === '') {
            $this->error('Gửi ảnh thì cần --alt là tên mẫu, để tả ảnh.');

            return self::FAILURE;
        }

        try {
            $name = (string) $this->option('name') ?: 'mau-'.Str::before((string) parse_url($url, PHP_URL_HOST), '.');
            $files = $shoot->execute($url, $name, (string) $this->option('out') ?: storage_path('app/theme-shots'));

            foreach (['computer' => 'trên máy tính', 'phone' => 'trên điện thoại'] as $screen => $where) {
                $this->line($to === '' ? $files[$screen] : "{$screen}: media_id {$this->send($to, $files[$screen], "Mẫu website {$about} {$where}")}");
            }
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function send(string $to, string $file, string $alt): int
    {
        $answer = Http::acceptJson()->timeout(60)->attach('file', (string) file_get_contents($file), basename($file))->post($to, ['alt' => $alt]);

        if (! $answer->successful() || ! is_int($answer->json('media_id'))) {
            throw new RuntimeException('Chưa gửi được '.basename($file).": HTTP {$answer->status()} ".Str::limit((string) ($answer->json('message') ?? $answer->json('error')), 300));
        }

        return $answer->json('media_id');
    }
}
