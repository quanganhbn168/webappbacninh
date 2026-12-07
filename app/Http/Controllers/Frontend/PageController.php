<?php

namespace App\Http\Controllers\Frontend;

use App\Enums\ServiceSection;
use App\Models\OperationService;
use App\Models\PricingGroup;
use App\Models\PricingPlan;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Contracts\View\View;

/**
 * Fixed pages whose content is written in their Blade views (resources/views/site/pages).
 */
class PageController extends FrontendController
{
    public function services(): View
    {
        return $this->sitePage('services', 'site.services.index', [
            'websiteServices' => Service::query()->active()->with(['plans', 'image'])->where('section', ServiceSection::Website)->ordered()->get(),
            'otherServices' => Service::query()->active()->with(['plans', 'image'])->where('section', ServiceSection::General)->ordered()->get(),
            'operationServices' => OperationService::query()->active()->with(['plans', 'image'])->ordered()->get(),
            'projects' => Project::query()->forCatalog()->where('is_featured', true)->take(3)->get(),
            'plans' => PricingPlan::query()->inGroup('website')->take(4)->get(),
            'schemaType' => 'Service',
        ]);
    }

    public function hosting(): View
    {
        return $this->sitePage('hosting', 'site.pages.hosting', [
            'plans' => PricingPlan::query()->inGroup('hosting')->get(),
            'addons' => PricingPlan::query()->inGroup('hosting_addon')->get(),
            'schemaType' => 'Service',
        ]);
    }

    public function pricing(): View
    {
        $plans = PricingPlan::query()->inTable()->with('group')->get()->groupBy(fn (PricingPlan $plan): string => $plan->group->slug);

        return $this->sitePage('pricing', 'site.pages.pricing', [
            'plans' => $plans,
            'tabs' => PricingGroup::query()->tabs()->get()->filter(fn (PricingGroup $group): bool => $plans->has($group->slug))->values(),
            'schemaType' => 'Service',
            'schemaFaqs' => self::PRICING_FAQS,
        ]);
    }

    public function contact(): View
    {
        return $this->sitePage('contact', 'site.pages.contact', ['schemaType' => 'ContactPage']);
    }

    public function about(): View
    {
        return $this->sitePage('about', 'site.pages.about', [
            'projects' => Project::query()->forCatalog()->take(3)->get(),
            'schemaType' => 'AboutPage',
        ]);
    }

    public function agency(): View
    {
        return $this->sitePage('agency', 'site.pages.agency', ['schemaType' => 'Service']);
    }

    public function legal(string $key): View
    {
        return $this->sitePage($key, 'site.pages.legal.'.$key);
    }

    /** Shown on /bang-gia and in its FAQ schema. */
    public const PRICING_FAQS = [
        ['q' => 'Bảng giá đã bao gồm những gì?', 'a' => 'Giá tham khảo gồm thiết kế, lập trình và bàn giao theo phạm vi của từng gói. Tên miền, hosting và thuế (nếu có) được ghi rõ trong báo giá chính thức.'],
        ['q' => 'Có phát sinh chi phí trong quá trình triển khai không?', 'a' => 'Mọi yêu cầu ngoài phạm vi đã chốt sẽ được trao đổi và xác nhận chi phí trước khi thực hiện.'],
        ['q' => 'Thời gian hoàn thành website là bao lâu?', 'a' => 'Thời gian phụ thuộc thiết kế, tính năng, mức độ tích hợp và tiến độ cung cấp nội dung.'],
        ['q' => 'Tôi có thể yêu cầu thêm tính năng riêng không?', 'a' => 'Có. Các tính năng theo nghiệp vụ riêng sẽ được khảo sát, đánh giá và báo giá bổ sung.'],
        ['q' => 'Sau khi bàn giao có được hỗ trợ kỹ thuật không?', 'a' => 'Có thể lựa chọn gói hỗ trợ phù hợp. Phạm vi và thời gian hỗ trợ được quy định trong hợp đồng.'],
        ['q' => 'Có ưu đãi nào cho doanh nghiệp, tổ chức không?', 'a' => 'Hãy gửi phạm vi dự án và nhu cầu hợp tác để nhận phương án chi phí phù hợp.'],
    ];
}
