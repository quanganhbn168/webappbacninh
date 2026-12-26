<?php

namespace App\Filament\Resources\LandingPages\Schemas;

use App\Enums\TemplateType;
use App\Filament\Forms\IconPicker;
use App\Models\Service;
use App\Models\Template;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;

/** Admin fields of the layout that sells our own landing pages, grouped the way the page reads from top to bottom. */
final class OfferFields
{
    /** @return array<int, \Filament\Schemas\Components\Section> */
    public static function make(): array
    {
        return [
            LandingFields::section('Giá và mẫu lấy từ đâu', [
                Select::make('service_id')->label('Trang này bán dịch vụ nào')->native(false)->required()->searchable()
                    ->options(fn (): array => Service::query()->ordered()->get()->pluck('name', 'id')->all())
                    ->helperText('Giá hiện trên trang là các gói của dịch vụ này, đổi giá ở mục Bảng giá. Trang của dịch vụ sẽ dẫn sang đây.'),
                Select::make('content.theme_ids')->label('Mẫu cho khách mở thử')->multiple()->native(false)->maxItems(6)
                    ->options(fn (): array => Template::query()->active()->ordered()->where('type', TemplateType::Landing)->pluck('name', 'id')->all())
                    ->helperText('Chọn từ Kho giao diện, theo thứ tự muốn hiện. Ảnh và link demo sửa ở Kho giao diện.'),
            ], collapsed: false),
            LandingFields::section('Đầu trang', [
                LandingFields::text('hero_eyebrow', 'Dòng nhỏ phía trên'),
                LandingFields::text('hero_title', 'Tiêu đề lớn'),
                LandingFields::text('hero_highlight', 'Phần tiêu đề màu vàng'),
                LandingFields::area('hero_text', 'Mô tả', 3),
            ], collapsed: false),
            LandingFields::section('Cách chia trang (bỏ trống danh sách thì ẩn khối này)', [
                LandingFields::text('split_title', 'Tiêu đề khối'),
                LandingFields::area('split_text', 'Mô tả'),
                LandingFields::list('split_items', 'Các cách chia', [LandingFields::title(), IconPicker::make('icon'), LandingFields::text2('text', 'Nội dung')], 'title'),
            ]),
            LandingFields::section('Khách đang mất gì', [
                LandingFields::text('pains_title', 'Tiêu đề khối'),
                LandingFields::list('pains', 'Các ý', [LandingFields::title(), LandingFields::text2('text', 'Chuyện đang gặp'), LandingFields::text2('answer', 'Trang giải quyết thế nào')], 'title'),
            ]),
            LandingFields::section('Mẫu mở thử', [
                LandingFields::text('samples_title', 'Tiêu đề khối'),
                LandingFields::area('samples_text', 'Mô tả'),
            ]),
            LandingFields::section('Khối giá', [
                LandingFields::text('price_title', 'Tiêu đề khối'),
                LandingFields::area('price_text', 'Mô tả'),
                LandingFields::text('price_link_label', 'Chữ của link kèm theo'),
                LandingFields::text('price_link_url', 'Địa chỉ link')->regex('~^(/(?!/)|https://)~')->validationMessages(['regex' => 'Địa chỉ bắt đầu bằng / hoặc https://']),
            ]),
            LandingFields::section('Các bước làm', [
                LandingFields::text('steps_title', 'Tiêu đề khối'),
                LandingFields::list('steps', 'Các bước', [LandingFields::title(), LandingFields::text2('text', 'Nội dung')], 'title'),
            ]),
            LandingFields::section('Câu hỏi thường gặp', [
                LandingFields::text('faq_title', 'Tiêu đề khối'),
                LandingFields::list('faqs', 'Câu hỏi', [
                    LandingFields::title('question', 'Câu hỏi'),
                    Textarea::make('answer')->label('Trả lời')->rows(3)->required()->maxLength(1500)->columnSpanFull(),
                ], 'question', 'Thêm câu hỏi'),
            ]),
            LandingFields::section('Form cuối trang', [
                LandingFields::text('form_title', 'Tiêu đề'),
                LandingFields::area('form_text', 'Mô tả'),
                LandingFields::text('form_need', 'Nhu cầu điền sẵn')->helperText('Hiện trong mục Liên hệ để biết khách hỏi việc gì.'),
            ]),
        ];
    }
}
