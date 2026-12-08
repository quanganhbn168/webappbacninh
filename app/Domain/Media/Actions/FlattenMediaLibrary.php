<?php

namespace App\Domain\Media\Actions;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Moves every library file to the root of its disk: the media picker shows one folder per
 * distinct `directory`, so the library has none. Addresses written into content follow the file.
 *
 * Old files are removed only after every record and text points at the new ones, so a run that
 * stops half way can be started again.
 */
final class FlattenMediaLibrary
{
    /** Framework tables whose text is not content. */
    private const SKIPPED_TABLES = ['curator', 'migrations', 'cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs'];

    public function execute(): void
    {
        $addresses = [];
        $obsolete = [];

        $records = DB::table('curator')->whereNotNull('directory')->where('directory', '!=', '')->orderBy('id')->get();

        foreach ($records as $record) {
            /** @var FilesystemAdapter $disk */
            $disk = Storage::disk($record->disk);

            // A record whose file is gone keeps its path; only the folder is dropped.
            if (! $disk->exists($record->path)) {
                DB::table('curator')->where('id', $record->id)->update(['directory' => null]);

                continue;
            }

            $path = $this->rootPath($disk, $record);
            $name = pathinfo($path, PATHINFO_FILENAME);
            $this->copy($disk, $record->path, $path);
            $addresses[$record->path] = $path;
            $obsolete[] = [$disk, $record->path];

            // Crops made in the admin live in a folder named after their picture.
            $curations = json_decode((string) $record->curations, true) ?: [];

            foreach ($curations as $index => $item) {
                $curation = $item['curation'] ?? [];

                if (! isset($curation['path']) || ! $disk->exists($curation['path'])) {
                    continue;
                }

                $target = $name.'/'.basename($curation['path']);
                $old = ltrim($curation['path'], '/');

                if ($old !== $target) {
                    $this->copy($disk, $old, $target);
                    $addresses[$old] = $target;
                    $obsolete[] = [$disk, $old];
                }

                $curations[$index]['curation']['path'] = $target;
                $curations[$index]['curation']['directory'] = $name;
                $curations[$index]['curation']['url'] = $disk->url($target);
            }

            DB::table('curator')->where('id', $record->id)->update([
                'directory' => null,
                'name' => $name,
                'path' => $path,
                'curations' => $record->curations === null ? null : json_encode($curations),
            ]);
        }

        $this->rewriteContent($addresses);

        foreach ($obsolete as [$disk, $path]) {
            $disk->delete($path);
        }

        foreach ($obsolete as [$disk, $path]) {
            $this->removeEmptyFolders($disk, dirname($path));
        }
    }

    /** A folder still holding anything is left alone. */
    private function removeEmptyFolders(Filesystem $disk, string $folder): void
    {
        for (; $folder !== '.' && $folder !== '' && $disk->exists($folder); $folder = dirname($folder)) {
            if ($disk->allFiles($folder) !== []) {
                return;
            }

            $disk->deleteDirectory($folder);
        }
    }

    /** The file's name at the root, numbered when another file or record already has it. */
    private function rootPath(Filesystem $disk, object $record): string
    {
        $name = pathinfo($record->path, PATHINFO_FILENAME);
        $extension = pathinfo($record->path, PATHINFO_EXTENSION);

        for ($number = 1; ; $number++) {
            $path = $name.($number > 1 ? '-'.$number : '').($extension !== '' ? '.'.$extension : '');

            if (DB::table('curator')->where('disk', $record->disk)->where('path', $path)->exists()) {
                continue;
            }

            // An identical file without a record is the copy left by an interrupted run.
            if (! $disk->exists($path) || $disk->get($path) === $disk->get($record->path)) {
                return $path;
            }
        }
    }

    private function copy(Filesystem $disk, string $from, string $to): void
    {
        if (! $disk->exists($to) && ! $disk->copy($from, $to)) {
            throw new \RuntimeException("Could not copy {$from} to {$to}.");
        }
    }

    /** @param  array<string, string>  $addresses  old path => new path */
    private function rewriteContent(array $addresses): void
    {
        if ($addresses === []) {
            return;
        }

        $replacements = [];

        foreach ($addresses as $old => $new) {
            $replacements["storage/{$old}"] = "storage/{$new}";
            // The same address as written inside a JSON column.
            $replacements[str_replace('/', '\/', "storage/{$old}")] = str_replace('/', '\/', "storage/{$new}");
        }

        foreach (Schema::getTables(Schema::getCurrentSchemaName()) as $table) {
            $table = $table['name'];

            if (in_array($table, self::SKIPPED_TABLES, true) || ! Schema::hasColumn($table, 'id')) {
                continue;
            }

            foreach (Schema::getColumns($table) as $column) {
                if (! preg_match('/char|text|json/i', $column['type_name'])) {
                    continue;
                }

                $column = $column['name'];

                DB::table($table)->select(['id', $column])->where($column, 'like', '%storage%')->orderBy('id')
                    ->each(function (object $row) use ($table, $column, $replacements): void {
                        $value = strtr((string) $row->{$column}, $replacements);

                        if ($value !== $row->{$column}) {
                            DB::table($table)->where('id', $row->id)->update([$column => $value]);
                        }
                    });
            }
        }
    }
}
