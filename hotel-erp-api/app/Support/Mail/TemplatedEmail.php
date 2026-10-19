<?php

declare(strict_types=1);

namespace App\Support\Mail;

use Illuminate\Mail\Mailable as BaseMailable;
use Illuminate\Queue\SerializesModels;

/**
 * Base class for every transactional email sent by Maison.
 *
 * Subclasses are pure value carriers: they set the recipient,
 * the subject, the template, and the public properties the
 * template needs. They MUST NOT do any work — the listener
 * is responsible for queuing via {@see MailService}.
 *
 * Conventions:
 *   - Subject is set in the constructor (call sites stay short).
 *   - The Markdown template path is set via the `$markdown`
 *     property; the shared `emails/layouts/maison` layout is
 *     applied automatically (Laravel convention).
 *   - Public properties on the Mailable are auto-serialized to
 *     the view (Laravel convention).
 *   - Subclasses should be `final` and `readonly` where possible.
 */
abstract class TemplatedEmail extends BaseMailable
{
    use SerializesModels;

    public string $emailCategory;

    /**
     * D-086 — on ne déclare PAS `$subject` ici. Le parent
     * {@see \Illuminate\Mail\Mailable} l'a déjà déclaré
     * (`$subject`), et PHP 8.3 refuse la redéclaration. À la place,
     * les sous-classes construisent l'objet SANS appeler
     * `parent::__construct()` (le parent n'a pas de constructeur
     * non-default) et définissent le subject via
     * {@see envelope()} — c'est ce que font déjà
     * {@see \App\Mail\Identity\WelcomeGenericEmail} et les autres.
     */
    public function __construct(string $category)
    {
        $this->emailCategory = $category;
    }
}
