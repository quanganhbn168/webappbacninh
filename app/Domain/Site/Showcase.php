<?php

namespace App\Domain\Site;

/**
 * The websites running in <x-showcase>, at the top of the home page and of the projects page.
 * "key" names their pictures in public/images/showcase.
 */
final class Showcase
{
    public const SITES = [
        ['key' => 'hgtrip', 'name' => 'HG Trip', 'address' => 'hgtrip.vn'],
        ['key' => 'camkhetravel', 'name' => 'CamKheTravel', 'address' => 'camkhetravel.vn'],
        ['key' => 'cnetpos', 'name' => 'CNETPOS', 'address' => 'cnetpos.vn'],
        ['key' => 'cam-khe-xanh', 'name' => 'Cẩm Khê Xanh', 'address' => 'xeghepcamkhexanh.com'],
    ];
}
