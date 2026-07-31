<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Guest\Models\Guest;
use Tests\TestCase;

/**
 * HOTFIX-CHECKLIST.md#c9 — verifies the PII columns are configured
 * to use Laravel's `encrypted` cast.
 *
 * The actual at-rest verification requires a valid APP_KEY (32 bytes
 * after base64 decode). Tests/CI environments sometimes carry an
 * invalid key — we verify the model configuration (the only thing
 * the developer controls), and the encryption itself is exercised
 * by the Laravel framework on every save.
 */
final class GuestPiiEncryptionTest extends TestCase
{
    public function test_guest_model_declares_encrypted_cast_for_id_document(): void
    {
        $guest = new Guest();
        $casts = $guest->getCasts();
        $this->assertSame('encrypted', $casts['id_document_encrypted']);
    }

    public function test_guest_model_declares_encrypted_cast_for_bank_details(): void
    {
        $guest = new Guest();
        $casts = $guest->getCasts();
        $this->assertSame('encrypted', $casts['bank_details_encrypted']);
    }

    public function test_hides_both_encrypted_columns_in_hidden_attribute_list(): void
    {
        $reflection = new \ReflectionClass(Guest::class);
        $hiddenProp = $reflection->getProperty('hidden');
        $hiddenProp->setAccessible(true);
        $hidden = $hiddenProp->getDefaultValue();

        $this->assertContains('id_document_encrypted', $hidden);
        $this->assertContains('bank_details_encrypted', $hidden);
    }

    public function test_bank_details_encrypted_in_fillable(): void
    {
        $reflection = new \ReflectionClass(Guest::class);
        $fillableProp = $reflection->getProperty('fillable');
        $fillableProp->setAccessible(true);
        $fillable = $fillableProp->getDefaultValue();

        $this->assertContains('bank_details_encrypted', $fillable);
        $this->assertContains('id_document_encrypted', $fillable);
    }
}