<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Dịch vụ vận hành" was a second kind of service with the same address, page list and groups.
 * Its rows become ordinary services; the price plans and projects follow them to their new ids.
 */
return new class extends Migration
{
    private const OLD_TYPE = 'App\\Models\\OperationService';

    private const NEW_TYPE = 'App\\Models\\Service';

    public function up(): void
    {
        Schema::table('services', function (Blueprint $table): void {
            $table->json('scope')->nullable();
            $table->json('deliverables')->nullable();
            $table->json('process')->nullable();
        });

        DB::transaction(function (): void {
            foreach (DB::table('operation_services')->orderBy('id')->get() as $row) {
                $data = (array) $row;
                $oldId = $data['id'];
                $data['timeline'] = $data['cadence'];
                $data['is_landing'] = true;
                unset($data['id'], $data['cadence']);

                $newId = DB::table('services')->insertGetId($data);

                foreach (['priceables' => 'priceable', 'projectables' => 'projectable'] as $table => $morph) {
                    DB::table($table)->where($morph.'_type', self::OLD_TYPE)->where($morph.'_id', $oldId)
                        ->update([$morph.'_type' => self::NEW_TYPE, $morph.'_id' => $newId]);
                }
            }

            // Links left behind by services deleted long ago.
            DB::table('priceables')->where('priceable_type', self::OLD_TYPE)->delete();
            DB::table('projectables')->where('projectable_type', self::OLD_TYPE)->delete();
            DB::table('permissions')->where('name', 'like', '%:OperationService')->delete();
        });

        Schema::drop('operation_services');
    }
};
