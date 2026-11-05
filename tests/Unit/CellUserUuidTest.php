<?php

use App\Models\CellUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

uses(Tests\TestCase::class);

it('creates and updates a cell account with a generated UUID', function () {
    Schema::create('cell_users', function (Blueprint $table) {
        $table->uuid('id')->primary();
        $table->uuid('cell_id');
        $table->uuid('user_id');
        $table->json('permissions')->nullable();
        $table->timestamps();
        $table->unique(['cell_id', 'user_id']);
    });
    $cell = Str::uuid()->toString();
    $user = Str::uuid()->toString();
    try {
        $account = CellUser::updateOrCreate(
            ['cell_id' => $cell, 'user_id' => $user],
            ['permissions' => ['console.read']],
        );
        expect(Str::isUuid($account->id))->toBeTrue();
        $updated = CellUser::updateOrCreate(
            ['cell_id' => $cell, 'user_id' => $user],
            ['permissions' => ['console.read', 'console.write']],
        );
        expect($updated->id)->toBe($account->id)
            ->and(CellUser::where('cell_id', $cell)->count())->toBe(1)
            ->and($updated->fresh()->permissions)->toBe(['console.read', 'console.write']);
    } finally {
        Schema::dropIfExists('cell_users');
    }
});
