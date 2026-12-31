<?php

namespace App\Domain\SiteContent;

use App\Domain\Pages\SitePages;
use App\Enums\TemplateType;
use App\Models\Page;
use App\Models\PricingPlan;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Service;
use App\Models\Template;
use App\Models\TemplateCategory;
use App\Models\ThemeFeature;
use App\Support\Icons;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * What an AI may change on the site, with the limits of the admin forms. Whatever is not listed
 * here cannot be changed this way: addresses, articles, settings and accounts. Nothing is ever deleted.
 */
final class ContentTypes
{
    /** The key of an entry that is not on the site yet. */
    public const NEW = 'new';

    /** What can be added: the fields it cannot do without, and what holds when the AI says nothing about it. */
    private const ADDABLE = [
        'project' => [
            'required' => ['title', 'excerpt', 'project_category_id'],
            'defaults' => ['is_active' => true, 'is_featured' => false, 'order' => 0],
        ],
        'price' => [
            'required' => ['service_id', 'name', 'price'],
            'defaults' => ['is_active' => true, 'is_featured' => false, 'order' => 0],
        ],
        'template' => [
            'required' => ['name', 'type', 'industry_name', 'description'],
            'defaults' => ['is_active' => true, 'is_featured' => false, 'order' => 0],
        ],
    ];

    /** @var array<string, array{name: string, model: class-string<Model>, title: string, key: string, shown: array<int, string>, note: string}> */
    private const TYPES = [
        'project' => [
            'name' => 'Dự án', 'model' => Project::class, 'title' => 'title', 'key' => 'id',
            'shown' => ['is_active', 'is_featured', 'order', 'client'],
            'note' => 'Xếp dự án is_featured trước, rồi tới order nhỏ trước. Dự án đứng đầu hiện đầu tiên ở trang Dự án, 3 dự án đầu hiện ở trang chủ. Dự án ẩn thì địa chỉ của nó dẫn về trang Dự án. image_id là ảnh trên thẻ và ảnh khi chia sẻ, nên ngang 16:10, rộng từ 1440px. gallery là bộ ảnh ở trang chi tiết, ảnh đầu mở đầu, nên rộng từ 1600px. Thêm dự án thì dùng key new, địa chỉ tự sinh từ tên; thiếu image_id thì thẻ hiện ảnh minh hoạ chung.',
        ],
        'service' => [
            'name' => 'Dịch vụ', 'model' => Service::class, 'title' => 'title', 'key' => 'id',
            'shown' => ['is_active', 'order', 'card_title'],
            'note' => 'Giá của dịch vụ nằm ở loại price. Dịch vụ có trang riêng (is_landing) dùng các khối audiences, problems, pages, features, scope, deliverables, process, faqs; dịch vụ còn lại dùng content. quote_terms là các điều khoản in trên báo giá PDF, mỗi mục gồm title và text, mục đầu đứng ngay dưới các gói; có điều khoản thì trang mới có nút tải báo giá, còn giá và hạng mục thì PDF tự lấy từ gói giá. image_id là ảnh bên phải tiêu đề, nên ngang 16:10, rộng từ 1200px; để trống thì trang hiện hình vẽ riêng của dịch vụ đó. secondary_image_id là ảnh phụ giữa trang, khung dẹt khoảng 16:7.',
        ],
        'price' => [
            'name' => 'Gói giá', 'model' => PricingPlan::class, 'title' => 'name', 'key' => 'id',
            'shown' => ['price_prefix', 'price', 'price_suffix', 'is_active', 'is_featured', 'order'],
            'note' => 'Mỗi gói thuộc một dịch vụ, tên dịch vụ đứng trước tên gói. Gói hiện ở trang dịch vụ đó, ở bảng giá chung, trang chủ và các dịch vụ bán kèm. Sửa một lần là đổi ở mọi nơi đó. Chữ giá ghép từ price_prefix, price, price_suffix. also_service_ids là các dịch vụ khác cũng hiện gói này. comparison_answers là cột của gói trong bảng so sánh ở trang dịch vụ, mỗi dòng gồm label (điều so sánh) và answer (Có, hoặc vài chữ); dòng không có trong danh sách là gói không có. Gửi là thay trọn cột. Thêm gói thì dùng key new: xem gói khác cùng dịch vụ để lấy đúng các label, các dịch vụ hiện kèm và chọn order cho đúng chỗ.',
        ],
        'template' => [
            'name' => 'Mẫu ở Kho giao diện', 'model' => Template::class, 'title' => 'name', 'key' => 'id',
            'shown' => ['code', 'industry_name', 'demo_url', 'image_id', 'is_active', 'is_featured', 'order'],
            'note' => 'Mẫu website khách xem ở trang Kho giao diện và trang từng ngành. Mẫu is_featured đứng trước, rồi tới order nhỏ trước. Thêm mẫu thì dùng key new: mã WABN và địa chỉ tự sinh, mẫu hiện ngay khi ghi. demo_url là web chạy thử khách bấm vào xem, phải mở được rồi mới ghi. industry_name là tên ngành: options là các ngành đang có, tên khác thì tạo ngành mới, nên xem kỹ trước để không đẻ ra hai ngành gần giống nhau. feature_ids là bộ lọc Tính năng. image_id là ảnh trên thẻ, ngang 16:10, rộng 1200px, chụp đầu trang chủ của demo. gallery là bộ ảnh ở trang chi tiết: ảnh máy tính trước, rồi ảnh điện thoại dọc 480x1100. Trên máy có mã nguồn webappbacninh thì tự chụp và gửi cả hai bằng: php artisan themes:shoot <demo_url> --name=<ten-khong-dau> --alt="<tên mẫu>" --to="<link trong send_pictures>", lệnh trả về media_id. price, sale_price là số đồng, để trống thì hiện Liên hệ, không tự nghĩ ra giá. Mẫu ẩn thì địa chỉ của nó dẫn về Kho giao diện. Mẫu có demo_layout chạy bằng bố cục có sẵn thì nội dung demo sửa trong trang quản trị.',
        ],
        'page' => [
            'name' => 'Trang cố định', 'model' => Page::class, 'title' => 'title', 'key' => 'key',
            'shown' => ['banner_title', 'meta_title'],
            'note' => 'Chỉ sửa được tiêu đề, phần mở đầu, ảnh đầu trang và phần hiện trên Google. banner_title là tiêu đề lớn (H1), banner_highlight là phần nối tiếp in màu vàng. Để trống meta thì trang dùng câu mặc định. banner_image_id là ảnh bên phải tiêu đề, đặt trên nền tối, tỷ lệ 16:10; để trống thì trang hiện hình vẽ có sẵn. og_image_id là ảnh khi chia sẻ link, tỷ lệ 1.91:1, để trống thì dùng ảnh đầu trang.',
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
            'price' => PricingPlan::query()->with('service')->orderBy('service_id')->orderBy('order')->orderBy('id')->get(),
            'service' => Service::query()->ordered()->get(),
            'template' => Template::query()->with('category')->orderByDesc('is_active')->orderByDesc('is_featured')->ordered()->get(),
            // A page nobody has edited yet has no row, but it can be edited like the others.
            'page' => new Collection(array_map(self::page(...), array_keys(SitePages::PAGES))),
            default => throw new ContentChangeRefused("Không có loại '{$type}'."),
        };
    }

    public static function find(string $type, string $key, bool $lock = false): Model
    {
        $about = self::get($type);
        $found = match (true) {
            $key === self::NEW && self::forNew($type) !== null => new $about['model'],
            $type === 'page' && isset(SitePages::PAGES[$key]) => self::page($key, $lock),
            $type !== 'page' && ctype_digit($key) => $about['model']::query()->when($lock, fn ($query) => $query->lockForUpdate())->find((int) $key),
            default => null,
        };

        return $found ?? throw new ContentChangeRefused("Không có {$about['name']} nào mang key '{$key}'.");
    }

    /** @return array{required: array<int, string>, defaults: array<string, mixed>}|null null: nothing of this type can be added */
    public static function forNew(string $type): ?array
    {
        return self::ADDABLE[$type] ?? null;
    }

    /** The same thing asked for twice would stand on the site twice. Two services may each have a plan "Cơ bản". */
    public static function exists(string $type, Model $record): bool
    {
        $title = self::get($type)['title'];

        return $record->newQuery()->where($title, $record->getAttribute($title))
            ->when($record instanceof PricingPlan, fn ($query) => $query->where('service_id', $record->getAttribute('service_id')))
            ->exists();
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

        // "Cơ bản" alone does not say of what.
        return $record->service ? "{$record->service->name}: {$title}" : $title;
    }

    /** The page visitors see; a price has none of its own, a project or a design gets one when it is added. */
    public static function url(Model $record): ?string
    {
        return $record instanceof PricingPlan || (! $record instanceof Page && ! $record->exists) ? null : $record->getAttribute('url');
    }

    /**
     * The fields of a type: what each one is, and what it accepts. A picture field holds numbers of the media library.
     *
     * @return array<string, array{label: string, rules: array<string, array<int, mixed>>, options?: array<int, string>, picture?: true}>
     */
    public static function fields(string $type): array
    {
        self::get($type);

        return match ($type) {
            'project' => [
                'title' => self::text('Tên dự án', required: true),
                'excerpt' => self::text('Mô tả ngắn', 2000, required: true),
                'project_category_id' => self::projectCategory(),
                'image_id' => self::picture('Ảnh đại diện'),
                'gallery' => self::gallery('Bộ ảnh dự án'),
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
                'image_id' => self::picture('Ảnh đại diện'),
                'secondary_image_id' => self::picture('Ảnh phụ'),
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
                'quote_terms' => ['label' => 'Điều khoản trên báo giá PDF', 'rules' => [
                    '' => ['nullable', 'list', 'max:20'], '.*' => ['array:title,text'],
                    // The admin form writes "title: text" on one line.
                    '.*.title' => ['required', 'string', 'max:80', 'not_regex:/[:\r\n]/'], '.*.text' => ['required', 'string', 'max:500', 'not_regex:/[\r\n]/'],
                ]],
                'meta_title' => self::text('Tiêu đề trên Google'),
                'meta_description' => self::text('Mô tả trên Google', 500),
                'noindex' => self::flag('Chưa cho lên Google'),
                'is_active' => self::flag('Đang hiện'),
                'order' => self::order(),
            ],
            'price' => [
                'service_id' => self::service(),
                'name' => self::text('Tên gói', required: true),
                'price_prefix' => self::text('Chữ trước giá', 30),
                'price' => self::text('Giá', 60, required: true),
                'price_suffix' => self::text('Chữ sau giá', 30),
                'summary' => self::text('Mô tả ngắn', 1000),
                'features' => self::lines('Hạng mục trong gói'),
                'badge' => self::text('Nhãn gói nổi bật', 60),
                'cta_label' => self::text('Chữ trên nút', 60),
                'also_service_ids' => self::otherServices(),
                'comparison_answers' => ['label' => 'Cột của gói trong bảng so sánh', 'rules' => [
                    '' => ['nullable', 'list', 'max:30'], '.*' => ['array:label,answer'],
                    '.*.label' => ['required', 'string', 'max:255', 'distinct:ignore_case'], '.*.answer' => ['nullable', 'string', 'max:120'],
                ]],
                'is_featured' => self::flag('Gói nổi bật'),
                'is_active' => self::flag('Đang hiện'),
                'order' => self::order(),
            ],
            'template' => [
                'name' => self::text('Tên mẫu', required: true),
                'type' => ['label' => 'Loại website', 'options' => TemplateType::options(), 'rules' => ['' => ['required', 'string', 'in:'.implode(',', array_keys(TemplateType::options()))]]],
                'industry_name' => ['options' => TemplateCategory::query()->orderBy('name')->pluck('name')->all()] + self::text('Ngành, tên mới thì tạo ngành mới', required: true),
                'description' => self::text('Mô tả ngắn', 2000, required: true),
                'demo_url' => ['label' => 'Link web chạy thử', 'rules' => ['' => ['nullable', 'url:http,https', 'max:255']]],
                'image_id' => self::picture('Ảnh trên thẻ'),
                'gallery' => self::gallery('Bộ ảnh ở trang chi tiết'),
                'badge' => self::text('Nhãn', 50),
                'tags' => self::lines('Thẻ nổi bật, 3 thẻ đầu hiện ở kho'),
                'feature_ids' => self::themeFeatures(),
                'audiences' => self::lines('Phù hợp với ai'),
                'pages' => self::lines('Các trang có sẵn'),
                'included_features' => self::lines('Chức năng và tiêu chuẩn bàn giao'),
                'customizations' => self::lines('Có thể tuỳ chỉnh'),
                'price' => self::money('Chi phí tham khảo từ (đồng)'),
                'sale_price' => self::money('Giá khuyến mãi (đồng)'),
                'duration' => self::text('Thời gian triển khai', 100),
                'year' => ['label' => 'Năm', 'rules' => ['' => ['nullable', 'integer', 'min:2000', 'max:2100']]],
                'meta_title' => self::text('Tiêu đề trên Google'),
                'meta_description' => self::text('Mô tả trên Google', 500),
                'is_active' => self::flag('Đang hiện'),
                'is_featured' => self::flag('Nổi bật'),
                'order' => self::order(),
            ],
            'page' => [
                'title' => self::text('Tên trang', required: true),
                'banner_eyebrow' => self::text('Dòng chữ nhỏ trên tiêu đề'),
                'banner_title' => self::text('Tiêu đề lớn'),
                'banner_highlight' => self::text('Phần tiêu đề in màu vàng'),
                'banner_subtitle' => self::text('Đoạn mô tả dưới tiêu đề', 2000),
                'banner_image_id' => self::picture('Ảnh đầu trang'),
                'og_image_id' => self::picture('Ảnh khi chia sẻ link'),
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

    private static function picture(string $label): array
    {
        return ['label' => $label, 'picture' => true, 'rules' => ['' => ['nullable', 'integer', Pictures::inLibrary()]]];
    }

    private static function gallery(string $label): array
    {
        return ['label' => $label, 'picture' => true, 'rules' => [
            '' => ['nullable', 'list', 'max:30'], '.*' => ['required', 'integer', 'distinct', Pictures::inLibrary()],
        ]];
    }

    private static function money(string $label): array
    {
        return ['label' => $label, 'rules' => ['' => ['nullable', 'integer', 'min:0', 'max:4000000000']]];
    }

    private static function themeFeatures(): array
    {
        $names = ThemeFeature::query()->orderBy('name')->pluck('name', 'id')->all();

        return ['label' => 'Bộ lọc Tính năng', 'options' => $names, 'rules' => [
            '' => ['nullable', 'list', 'max:30'], '.*' => ['required', 'integer', 'distinct', 'in:'.implode(',', array_keys($names))],
        ]];
    }

    private static function projectCategory(): array
    {
        $names = ProjectCategory::query()->orderBy('id')->pluck('name', 'id')->all();

        return ['label' => 'Nhóm dự án', 'options' => $names, 'rules' => ['' => ['required', 'integer', 'in:'.implode(',', array_keys($names))]]];
    }

    private static function service(): array
    {
        $names = self::serviceNames();

        return ['label' => 'Thuộc dịch vụ', 'options' => $names, 'rules' => ['' => ['required', 'integer', 'in:'.implode(',', array_keys($names))]]];
    }

    private static function otherServices(): array
    {
        $names = self::serviceNames();

        return ['label' => 'Hiện thêm ở dịch vụ khác', 'options' => $names, 'rules' => [
            '' => ['nullable', 'list', 'max:50'], '.*' => ['required', 'integer', 'distinct', 'in:'.implode(',', array_keys($names))],
        ]];
    }

    /** @return array<int, string> */
    private static function serviceNames(): array
    {
        return Service::query()->ordered()->get()->pluck('name', 'id')->all();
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
