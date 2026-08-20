<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * HOTFIX-CHECKLIST.md#c9 — Add `bank_details_encrypted` to `guests`.
 *
 * Sprint A2 completes the PII encryption by adding the second PII
 * column that the Guest::$casts now declares. Required because the
 * model expects the column to exist (otherwise `bank_details_encrypted`
 * is silently dropped during fill, which is worse than a 500 — the
 * data just vanishes).
 *
 * The column is nullable (text) to match `id_document_encrypted`'s
 * shape — both store the Laravel `encrypted` cast output, which
 * is base64(iv || ciphertext) and varies in length.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guests', function (Blueprint $table): void {
            // Encrypted bank details (IBAN, BIC, account holder).
            // Never logged. Never returned by default — listed in $hidden.
            $table->text('bank_details_encrypted')->nullable()->after('id_document_last4');
        });
    }

    public function down(): void
    {
        Schema::table('guests', function (Blueprint $table): void {
            $table->dropColumn('bank_details_encrypted');
        });
    }
};
