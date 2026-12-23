<?php

namespace App\Domain\SiteContent;

use App\Domain\Pages\SitePages;
use App\Models\Page;
use App\Models\PricingPlan;
use App\Models\Project;
use App\Models\Service;
use App\Support\Icons;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * What an AI may change on the site, with the limits of the admin forms. Whatever is not listed
 * here cannot be changed this way: addresses, pictures, articles, settings and accounts.
 */
final class ContentTypes
{
    /** @var array<string, array{name: string, model: class-string<Model>, title: string, key: string, shown: array<int, string>, note: string}> */
    private const TYPES = [
        'project' => [
            'name' => 'Dự án', 'model' => Project::class, 'title' => 'title', 'key' => 'id',
            'shown' => ['is_active', 'is_featured', 'order', 'client'],
            'note' => 'Xếp dự án is_featured trước, rồi tới order nhỏ trước. Dự án đứng đầu nằm ở ô "Dự án nổi bật" của trang Dự án, 3 dự án đầu hiện ở trang chủ. Dự án ẩn thì địa chỉ của nó dẫn về trang Dự án.',
        ],
        'service' => [
            'name' => 'Dịch vụ', 'model' => Service::class, 'title' => 'title', 'key' => 'id',
            'shown' => ['is_active', 'order', 'card_title'],
            'note' => 'Giá của dịch vụ nằm ở loại price. Dịch vụ có trang riêng (is_landing) dùng các khối audiences, problems, pages, features, scope, deliverables, process, faqs; dịch vụ còn lại dùng content.',
        ],
        'price' => [
            'name' => 'Gói giá', 'model' => PricingPlan::class, 'title' => 'name', 'key' => 'id',
            'shown' => ['price_prefix', 'price', 'price_suffix', 'is_active', 'show_in_table', 'is_featured', 'order'],
            'note' => 'Một gói có thể hiện ở nhiều nơi: bảng giá chung, trang chủ, trang dịch vụ. Sửa một lần là đổi ở mọi nơi đó. Chữ giá ghép từ price_prefix, price, price_suffix.',
        ],
        'page' => [
            'name' => 'Trang cố định', 'model' => Page::class, 'title' => 'title', 'key' => 'key',
            'shown' => ['banner_title', 'meta_title'],
            'note' => 'Chỉ sửa được tiêu đề, phần mở đầu và phần hiện trên Google. banner_title là tiêu đề lớn (H1), banner_highlight là phần nối tiếp in màu vàng. Để trống meta thì trang dùng câu mặc định.',
        ],
    ];

    /** @return array<int, string> */
    public static function names(): array
    {
        return array_keys(self::TYPES);
    }

    /** @return array{name: string, model: class-string<Model>, title: string, key: string, shown: array<int, string>, note: string} */
    public static function get(string $type): array
    {
        return self::TYPES[$type] ?? throw new ContentChangeRefused("Không có loại '{$type}'. Các loại sửa được: ".implode(', ', self::names()).'.');
    }

    /** @return Collection<int, covariant Model> in the order visitors see them */
    public static function all(string $type): Collection
    {
        return match ($type) {
            'project' => Project::query()->orderByDesc('is_active')->orderByDesc('is_featured')->orderBy('order')->orderBy('id')->get(),
            'price' => PricingPlan::query()->with(['group', 'services'])->orderBy('pricing_group_id')->orderBy('order')->orderBy('id')->get(),
            'service' => Service::query()->ordered()->get(),
            // A page nobody has edited yet has no row, but it can be edited like the others.
            'page' => new Collection(array_map(self::page(...), array_keys(SitePages::PAGES))),
            default => throw new ContentChangeRefused("Không có loại '{$type}'."),
        };
    }

    public static function find(string $type, string $key, bool $lock = false): Model
    {
        $about = self::get($type);
        $found = match (true) {
            $type === 'page' && isset(SitePages::PAGES[$key]) => self::page($key, $lock),
            $type !== 'page' && ctype_digit($key) => $about['model']::query()->when($lock, fn ($query) => $query->lockForUpdate())->find((int) $key),
            default => null,
        };

        return $found ?? throw new ContentChangeRefused("Không có {$about['name']} nào mang key '{$key}'.");
    }

    public static function key(string $type, Model $record): string
    {
        return (string) $record->getAttribute(self::get($type)['key']);
    }

    public static function title(string $type, Model $record): string
    {
        $title = (string) $record->getAttribute(self::get($type)['title']);

        if (! $record instanceof PricingPlan) {
            return $title;
        }
        // "Cơ bản" alone does not say of what. A plan outside the price table belongs to its services.
        $of = $record->group?->name ?? $record->services->map(fn (Service $service): string => $service->card_title ?: $service->title)->implode(', ');

        return $of === '' ? $title : "{$of}: {$title}";
    }

    /** The page visitors see; a price has none of its own. */
    public static function url(Model $record): ?string
    {
        return $record instanceof PricingPlan ? null : $record->getAttribute('url');
    }

    /**
     * The fields of a type: what each one is, and what it accepts.
     *
     * @return array<string, array{label: string, rules: array<string, array<int, mixed>>}>
     */
    public static function fields(string $type): array
    {
        self::get($type);

        return match ($type) {
            'project' => [
                'title' => self::text('Tên dự án', required: true),
                'excerpt' => self::text('Mô tả ngắn', 2000, required: true),
                'client' => self::text('Khách hàng'),
                'year' => ['label' => 'Năm', 'rules' => ['' => ['nullable', 'integer', 'min:2000', 'max:2100']]],
                'duration' => self::text('Thời gian thực hiện', 100),
                'cost' => self::text('Chi phí tham khảo'),
                'link' => ['label' => 'Link website của dự án', 'rules' => ['' => ['nullable', 'url:http,https', 'max:255']]],
                'challenge' => self::html('Bài toán ban đầu'),
                'solution' => self::html('Giải pháp triển khai'),
                'results' => self::lines('Kết quả đạt được'),
                'deliverables' => self::lines('Hạng mục bàn giao'),
                'meta_title' => self::text('Tiêu đề trên Google'),
                'meta_description' => self::text('Mô tả trên Google', 500),
                'is_active' => self::flag('Đang hiện'),
                'is_featured' => self::flag('Dự án nổi bật'),
                'order' => self::order(),
            ],
            'service' => [
                'title' => self::text('Tên dịch vụ', required: true),
                'eyebrow' => self::text('Nhãn phụ'),
                'highlight' => self::text('Điểm nhấn'),
                'description' => self::text('Mô tả ngắn', 2000),
                'timeline' => self::text('Thời gian, chu kỳ'),
                'cta' => self::text('Chữ trên nút kêu gọi'),
                'need_value' => self::text('Nhu cầu điền sẵn trong form'),
                'card_title' => self::text('Tên ngắn trên thẻ', 60),
                'card_text' => self::text('Mô tả trên thẻ', 120),
                'content' => self::html('Nội dung trang'),
                'audiences' => self::lines('Phù hợp với ai'),
                'problems' => self::cards('Vấn đề thường gặp'),
                'pages' => self::lines('Các trang đề xuất'),
                'features' => self::cards('Tính năng nổi bật'),
                'scope' => self::cards('Phạm vi công việc'),
                'deliverables' => self::lines('Sản phẩm bàn giao'),
                'process' => ['label' => 'Quy trình', 'rules' => [
                    '' => ['nullable', 'list', 'max:20'], '.*' => ['array:step,title,text'], '.*.step' => ['nullable', 'string', 'max:10'],
                    '.*.title' => ['required', 'string', 'max:255'], '.*.text' => ['nullable', 'string', 'max:1000'],
                ]],
                'faqs' => ['label' => 'Câu hỏi thường gặp', 'rules' => [
                    '' => ['nullable', 'list', 'max:30'], '.*' => ['array:q,a'],
                    '.*.q' => ['required', 'string', 'max:500'], '.*.a' => ['required', 'string', 'max:5000'],
                ]],
                'meta_title' => self::text('Tiêu đề trên Google'),
                'meta_description' => self::text('Mô tả trên Google', 500),
                'is_active' => self::flag('Đang hiện'),
                'order' => self::order(),
            ],
            'price' => [
                'name' => self::text('Tên gói', required: true),
                'price_prefix' => self::text('Chữ trước giá', 30),
                'price' => self::text('Giá', 60, required: true),
                'price_suffix' => self::text('Chữ sau giá', 30),
                'summary' => self::text('Mô tả ngắn', 1000),
                'features' => self::lines('Hạng mục trong gói'),
                'badge' => self::text('Nhãn gói nổi bật', 60),
                'cta_label' => self::text('Chữ trên nút', 60),
                'is_featured' => self::flag('Gói nổi bật'),
                'show_in_table' => self::flag('Hiện ở bảng giá chung'),
                'is_active' => self::flag('Đang hiện'),
                'order' => self::order(),
            ],
            'page' => [
                'title' => self::text('Tên trang', required: true),
                'banner_eyebrow' => self::text('Dòng chữ nhỏ trên tiêu đề'),
                'banner_title' => self::text('Tiêu đề lớn'),
                'banner_highlight' => self::text('Phần tiêu đề in màu vàng'),
                'banner_subtitle' => self::text('Đoạn mô tả dưới tiêu đề', 2000),
                'meta_title' => self::text('Tiêu đề trên Google'),
                'meta_description' => self::text('Mô tả trên Google', 500),
            ],
        };
    }

    private static function page(string $key, bool $lock = false): Page
    {
        return Page::query()->when($lock, fn ($query) => $query->lockForUpdate())
            ->firstOrNew(['key' => $key], ['title' => SitePages::title($key)]);
    }

    /** @return array{label: string, rules: array<string, array<int, mixed>>} */
    private static function text(string $label, int $max = 255, bool $required = false): array
    {
        return ['label' => $label, 'rules' => ['' => [$required ? 'required' : 'nullable', 'string', "max:{$max}"]]];
    }

    /** Printed through sanitizeHtml(), as what is typed in the admin is. */
    private static function html(string $label): array
    {
        return ['label' => "{$label} (HTML)", 'rules' => ['' => ['nullable', 'string', 'max:60000']]];
    }

    private static function lines(string $label): array
    {
        return ['label' => $label, 'rules' => ['' => ['nullable', 'list', 'max:50'], '.*' => ['required', 'string', 'max:255']]];
    }

    private static function cards(string $label): array
    {
        return ['label' => $label, 'rules' => [
            '' => ['nullable', 'list', 'max:30'], '.*' => ['array:icon,title,text'], '.*.icon' => ['nullable', 'string', self::knownIcon()],
            '.*.title' => ['required', 'string', 'max:255'], '.*.text' => ['nullable', 'string', 'max:1000'],
        ]];
    }

    private static function flag(string $label): array
    {
        return ['label' => $label, 'rules' => ['' => ['required', 'boolean']]];
    }

    private static function order(): array
    {
        return ['label' => 'Thứ tự, số nhỏ đứng trước', 'rules' => ['' => ['required', 'integer', 'min:0', 'max:9999']]];
    }

    private static function knownIcon(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! Icons::has((string) $value)) {
                $fail("Không có icon '{$value}'. Giữ icon đang dùng hoặc để trống.");
            }
        };
    }
}
