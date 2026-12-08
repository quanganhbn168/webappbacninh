<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class IndexPhpRedirectTest extends TestCase
{
    use DatabaseTransactions;

    #[DataProvider('addresses')]
    public function test_an_index_php_address_moves_to_the_clean_one(string $asked, string $target): void
    {
        $response = $this->get($asked);

        $response->assertStatus(301);
        $this->assertSame($target, $response->headers->get('Location'));
    }

    public static function addresses(): array
    {
        return [
            'home' => ['/index.php', '/'],
            'page' => ['/index.php/dich-vu', '/dich-vu'],
            'query string' => ['/index.php/dich-vu?page=2', '/dich-vu?page=2'],
            'query on home' => ['/index.php?utm_source=a', '/?utm_source=a'],
            'upper case and repeated' => ['/INDEX.PHP/index.php/dich-vu', '/dich-vu'],
            'never another host' => ['/index.php//example.org/x', '/example.org/x'],
        ];
    }

    public function test_clean_addresses_are_served_as_before(): void
    {
        $this->get('/dich-vu')->assertOk();
        // Only the front controller: a slug that merely starts the same way is not touched.
        $this->get('/index.phpx')->assertNotFound();
    }
}
