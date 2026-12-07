import { execFileSync } from 'node:child_process';

// The form test sends a real lead to the test database; remove what it left behind.
export default function globalTeardown() {
    execFileSync('php', ['artisan', 'tinker', '--execute=App\\Models\\Lead::query()->where("message", "Website cần kiểm tra: e2e.example")->delete();'], {
        env: { ...process.env, DB_DATABASE: 'webappbacninh_test', APP_ENV: 'testing' },
        stdio: 'ignore',
    });
}
