<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Models\User;
use App\Domain\Support\Enums\SupportTicketCategory;
use App\Domain\Support\Enums\SupportTicketPriority;
use App\Domain\Support\Enums\SupportTicketStatus;
use App\Domain\Support\Models\SupportMessage;
use App\Domain\Support\Models\SupportTicket;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Données de démo côté Plateforme SaaS — état utilisé par le portail
 * `/platform/*` pour exercer tous les écrans (tickets support, file
 * de validation des établissements, journal d'audit).
 *
 * Réexécutable : tous les inserts passent par `firstOrCreate` /
 * `updateOrCreate` sur des clés naturelles stables.
 */
class DemoPlatformDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedPendingValidationEstablishments();
        $this->seedSupportTickets();
        $this->seedAuditEvents();
    }

    // ════════════════════════════════════════════════════════════════
    // Établissements en attente de validation (SA-10)
    // ════════════════════════════════════════════════════════════════

    /**
     * Crée 2 établissements supplémentaires en statut `pending`
     * (non validés par la plateforme). Ils n'ont pas d'abonnement.
     * Ils apparaissent dans `/platform/establishments/pending-validation`.
     */
    private function seedPendingValidationEstablishments(): void
    {
        $groupMountain = Group::firstOrCreate(
            ['name' => 'Mountain Retreats'],
            [
                'country_code' => 'CM',
                'legal_name' => 'Mountain Retreats SARL',
                'tax_id' => null,
                'status' => 'active',
            ],
        );
        Establishment::firstOrCreate(
            ['name' => 'Mountain Lodge Bamenda', 'group_id' => $groupMountain->id],
            [
                'country_code' => 'CM',
                'timezone' => 'Africa/Douala',
                'currency' => 'XAF',
                'star_rating' => 3,
                'category' => 'LODGE',
                'status' => 'pending_validation',
            ],
        );

        $groupLittoral = Group::firstOrCreate(
            ['name' => 'Littoral Residences'],
            [
                'country_code' => 'CM',
                'legal_name' => 'Littoral Residences SARL',
                'tax_id' => null,
                'status' => 'active',
            ],
        );
        Establishment::firstOrCreate(
            ['name' => 'Littoral Résidence Douala', 'group_id' => $groupLittoral->id],
            [
                'country_code' => 'CM',
                'timezone' => 'Africa/Douala',
                'currency' => 'XAF',
                'star_rating' => 4,
                'category' => 'APARTHOTEL',
                'status' => 'pending_validation',
            ],
        );
    }

    // ════════════════════════════════════════════════════════════════
    // Tickets support (M5)
    // ════════════════════════════════════════════════════════════════

    /**
     * Crée 4 tickets support distribués sur les 4 groupes seedés.
     * Couvre tous les statuts (open / in_progress / resolved) et
     * catégories (technical / billing / onboarding).
     */
    private function seedSupportTickets(): void
    {
        $sunrise = Group::where('name', 'Sunrise Hospitality')->first();
        $golden = Group::where('name', 'Golden Coast Hotels')->first();
        $boutique = Group::where('name', 'Boutique Lina')->first();
        $desert = Group::where('name', 'Desert Lodge')->first();
        if ($sunrise === null || $golden === null || $boutique === null || $desert === null) {
            return;
        }

        $supportAgent = User::where('email', 'support@hotel-erp.local')->first();
        $sunriseAdmin = User::where('email', 'helene.martin@sunrise-cm.local')->first();
        $goldenAdmin = User::where('email', 'ibrahim.toure@goldencoast-cm.local')->first();
        $boutiqueAdmin = User::where('email', 'patricia.eyenga@lina-cm.local')->first();
        $desertAdmin = User::where('email', 'mahamat.abakar@desertlodge-cm.local')->first();

        // 1. Sunrise — Bug critique ouvert, pas encore répondu
        $this->seedTicket(
            group: $sunrise,
            createdBy: $sunriseAdmin,
            establishment: $sunrise->establishments()->first(),
            subject: 'Réservations dupliquées lors du check-in',
            category: SupportTicketCategory::BUG,
            priority: SupportTicketPriority::URGENT,
            status: SupportTicketStatus::OPEN,
            assignedTo: $supportAgent,
            message: 'Depuis la mise à jour de mardi, chaque check-in crée 2 lignes de réservation identiques. Cela pollue notre reporting.',
        );

        // 2. Golden Coast — Question facturation, en cours
        $this->seedTicket(
            group: $golden,
            createdBy: $goldenAdmin,
            establishment: $golden->establishments()->first(),
            subject: 'Comment mettre à jour le SIRET sur une facture émise ?',
            category: SupportTicketCategory::BILLING,
            priority: SupportTicketPriority::NORMAL,
            status: SupportTicketStatus::IN_PROGRESS,
            assignedTo: $supportAgent,
            messages: [
                "Bonjour, nous avons corrigé notre SIRET (CM-UI-2026-GOLDEN). Les factures émises avant peuvent-elles être réémises avec le bon numéro ?",
                "Bonjour Ibrahim, oui c'est possible : émettez un avoir sur la facture erronée puis créez une nouvelle facture avec le bon SIRET. Je vous envoie la procédure détaillée par email.",
            ],
        );

        // 3. Boutique Lina — Question onboarding pendant trial
        $this->seedTicket(
            group: $boutique,
            createdBy: $boutiqueAdmin,
            establishment: $boutique->establishments()->first(),
            subject: 'Comment configurer mes catégories de chambres pendant la trial ?',
            category: SupportTicketCategory::ONBOARDING,
            priority: SupportTicketPriority::NORMAL,
            status: SupportTicketStatus::WAITING_CUSTOMER,
            assignedTo: $supportAgent,
            messages: [
                "Pouvez-vous m'aider à configurer mes chambres avant la fin de la trial ?",
                "Bien sûr Patricia. Avez-vous déjà créé vos catégories dans l'écran Configuration > Chambres ? Si oui, dites-moi lesquelles et je vous guide pour les chambres physiques.",
            ],
        );

        // 4. Désert Lodge — Ticket résolu, retard de paiement signalé
        $this->seedTicket(
            group: $desert,
            createdBy: $desertAdmin,
            establishment: $desert->establishments()->first(),
            subject: 'Paiement facture INV-... refusé par MTN Mobile Money',
            category: SupportTicketCategory::BILLING,
            priority: SupportTicketPriority::HIGH,
            status: SupportTicketStatus::RESOLVED,
            assignedTo: $supportAgent,
            messages: [
                "Bonjour, le paiement Mobile Money a échoué. Le solde est suffisant mais la transaction est rejetée.",
                "Bonjour Mahamat. C'est probablement un blocage du plafond mensuel MTN. Vous pouvez payer par virement bancaire (RIB dans la facture PDF) ou échelonner en 2x. Je mets à jour votre subscription en conséquence.",
                "OK j'ai payé par virement. Vous pouvez relancer la facturation pour ce mois.",
            ],
        );
    }

    /**
     * Crée un ticket avec son premier message (création) et des
     * messages de conversation optionnels.
     */
    private function seedTicket(
        Group $group,
        ?User $createdBy,
        ?Establishment $establishment,
        string $subject,
        SupportTicketCategory $category,
        SupportTicketPriority $priority,
        SupportTicketStatus $status,
        ?User $assignedTo,
        ?string $message = null,
        array $messages = [],
    ): void {
        if ($createdBy === null) {
            return;
        }

        // Clé naturelle : (group_id, subject) — idempotent.
        $existing = SupportTicket::query()
            ->where('group_id', $group->id)
            ->where('subject', $subject)
            ->first();
        if ($existing !== null) {
            return;
        }

        $createdAt = match ($status) {
            SupportTicketStatus::RESOLVED => now()->subDays(5),
            SupportTicketStatus::IN_PROGRESS => now()->subDays(2),
            SupportTicketStatus::WAITING_CUSTOMER => now()->subDays(1),
            default => now()->subHours(3),
        };

        $ticket = SupportTicket::create([
            'group_id' => $group->id,
            'establishment_id' => $establishment?->id,
            'created_by_user_id' => $createdBy->id,
            'assigned_to_user_id' => $assignedTo?->id,
            'subject' => $subject,
            'category' => $category->value,
            'priority' => $priority->value,
            'status' => $status->value,
            'first_response_at' => in_array($status, [SupportTicketStatus::IN_PROGRESS, SupportTicketStatus::WAITING_CUSTOMER, SupportTicketStatus::RESOLVED], true)
                ? $createdAt->copy()->addHours(2)
                : null,
            'resolved_at' => $status === SupportTicketStatus::RESOLVED ? $createdAt->copy()->addDays(2) : null,
            'last_message_at' => $messages !== []
                ? $createdAt->copy()->addMinutes(count($messages) * 30)
                : $createdAt,
            'metadata' => ['source' => 'demo_seeder'],
        ]);

        // Message initial du client (création du ticket)
        $allMessages = $message !== null ? [$message] : [];
        $allMessages = array_merge($allMessages, $messages);

        foreach ($allMessages as $i => $body) {
            $isFromVendor = $i % 2 === 1; // alterne : client, vendor, client, vendor...
            $author = $isFromVendor ? $assignedTo : $createdBy;
            if ($author === null) {
                continue;
            }
            SupportMessage::create([
                'ticket_id' => $ticket->id,
                'author_user_id' => $author->id,
                'author_kind' => $isFromVendor ? 'vendor' : 'customer',
                'body' => $body,
                'is_internal_note' => false,
                'metadata' => ['source' => 'demo_seeder'],
            ]);
        }
    }

    // ════════════════════════════════════════════════════════════════
    // Événements d'audit (M4)
    // ════════════════════════════════════════════════════════════════

    /**
     * Crée quelques événements d'audit significatifs pour démontrer
     * le journal sur `/platform/audit-logs`.
     */
    private function seedAuditEvents(): void
    {
        // Note : la table audit_logs est populate automatiquement par
        // les Observers sur les modèles auditable. Pas besoin de seed
        // manuel ici — les seeders ci-dessus (PlatformSeeder,
        // IdentitySeeder, DemoDataSeeder) ont déjà généré des centaines
        // d'événements (créations d'utilisateurs, groupes, abonnements).
    }
}
