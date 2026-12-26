<?php

namespace App\Filament\Resources\Services\Schemas;

use App\Filament\Forms\SeoTitleInput;
use App\Filament\Forms\ServiceGroupSelect;
use App\Filament\Forms\IconPicker;
use App\Filament\Forms\ServiceContentFields;
use App\Filament\Forms\ServicePrices;
use App\Rules\UniqueServicePath;
use Awcodes\Curator\Components\Forms\CuratorPicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class ServiceForm
{
    public static function configure(Schema $schema): Schema
    {
        $isLanding = fn (Get $get): bool => (bool) $get('is_landing');

        return $schema
            ->components([
                Tabs::make('Dịch vụ')
                    ->id('service-form-tabs')
                    ->persistTab()
                    ->tabs([
                        Tab::make('Thông tin chung')->schema([
                            Section::make('Thông tin dịch vụ')->schema([
                                TextInput::make('title')->label('Tên dịch vụ')->required()->maxLength(255),
                                TextInput::make('slug')->label('Đường dẫn')->required()->maxLength(255)->alphaDash()
                                    ->prefix(url('/dich-vu').'/')
                                    ->rules(fn (?Model $record): array => [new UniqueServicePath($record)]),
                                Toggle::make('is_landing')->label('Trang đủ khối')->live()
                                    ->helperText('Bật: trang có thêm vấn đề, tính năng, phạm vi, quy trình, câu hỏi thường gặp. Tắt: trang chỉ có bài viết và bảng giá.')
                                    ->columnSpanFull(),
                                ServiceGroupSelect::make('thiet-ke-website')->columnSpanFull(),
                                TextInput::make('menu_key')->label('Mã menu')->maxLength(100),
                                TextInput::make('eyebrow')->label('Nhãn phụ')->maxLength(255)->placeholder('WEBSITE DOANH NGHIỆP'),
                                IconPicker::make('icon'),
                                TextInput::make('timeline')->label('Thời gian / chu kỳ')->maxLength(255)->placeholder('2 - 4 tuần, hoặc Theo tháng'),
                                TextInput::make('order')->label('Thứ tự')->numeric()->default(0),
                                Toggle::make('is_active')->label('Đang hiển thị')->default(true),
                            ])->columns(2),
                            ServicePrices::make(),
                            Section::make('Thẻ ở trang Dịch vụ')->schema([
                                TextInput::make('card_title')->label('Tên ngắn trên thẻ')->maxLength(60)
                                    ->helperText('Để trống sẽ dùng "Nhu cầu" hoặc tên dịch vụ.'),
                                TextInput::make('card_text')->label('Mô tả trên thẻ')->maxLength(120)
                                    ->helperText('Để trống sẽ cắt từ mô tả ngắn.'),
                            ])->columns(2),
                            Section::make('Giới thiệu')->schema([
                                Textarea::make('highlight')->label('Điểm nhấn')->rows(2),
                                Textarea::make('description')->label('Mô tả ngắn')->rows(3),
                            ])->columns(1),
                        ]),
                        Tab::make('Hình ảnh')->schema([
                            Section::make()->schema([
                                CuratorPicker::make('image_id')->label('Ảnh đại diện')->constrained(),
                                CuratorPicker::make('secondary_image_id')->label('Ảnh phụ')->constrained(),
                            ])->columns(2),
                        ]),
                        Tab::make('Nội dung')->schema([
                            Section::make('Bài viết trong trang')->schema([
                                RichEditor::make('content')->hiddenLabel()->helperText('Ví dụ: website ngành này nên có những trang nào, cần chuẩn bị nội dung gì.'),
                                Select::make('template_category_id')->label('Ngành')->relationship('industry', 'name')->preload()->searchable()->visible($isLanding)
                                    ->placeholder('Không gắn ngành')->helperText('Trang hiện các mẫu của ngành này trong Kho giao diện.'),
                            ]),
                            Section::make('Các khối của trang')->visible($isLanding)->schema([
                                TextInput::make('cta')->label('Nút kêu gọi')->maxLength(255)->placeholder('Nhận cấu trúc website doanh nghiệp'),
                                TextInput::make('need_value')->label('Nhu cầu điền sẵn trong form')->maxLength(255),
                                ServiceContentFields::textList('audiences', 'Phù hợp với ai?')->columnSpanFull(),
                                ServiceContentFields::cards('problems', 'Vấn đề thường gặp')->columnSpanFull(),
                                ServiceContentFields::textList('pages', 'Các trang đề xuất', 'Trang chủ')->columnSpanFull(),
                                ServiceContentFields::cards('features', 'Tính năng nổi bật')->columnSpanFull(),
                                ServiceContentFields::cards('scope', 'Phạm vi công việc')->columnSpanFull(),
                                ServiceContentFields::textList('deliverables', 'Sản phẩm bàn giao')->columnSpanFull(),
                                ServiceContentFields::process()->columnSpanFull(),
                                ServiceContentFields::faqs()->columnSpanFull(),
                            ])->columns(2),
                        ]),
                        Tab::make('SEO')->schema([
                            Section::make('SEO dịch vụ')->schema([
                                SeoTitleInput::make('meta_title'),
                                Textarea::make('meta_description')->label('Mô tả SEO')->rows(4),
                                Toggle::make('noindex')->label('Chưa cho lên Google')->helperText('Bật khi trang chưa đủ nội dung. Khách vẫn mở được, trang không nằm trong sitemap.'),
                            ])->columns(1),
                        ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
