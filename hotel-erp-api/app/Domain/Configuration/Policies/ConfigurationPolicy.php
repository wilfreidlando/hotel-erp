<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Policies;

use App\Domain\Configuration\Models\Currency;
use App\Domain\Configuration\Models\DocumentTemplate;
use App\Domain\Configuration\Models\EmailTemplate;
use App\Domain\Configuration\Models\RatePeriod;
use App\Domain\Configuration\Models\RoleThreshold;
use App\Domain\Configuration\Models\SmsTemplate;
use App\Domain\Configuration\Models\Tax;
use App\Domain\Configuration\Models\WorkflowDefinition;
use App\Domain\Identity\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * RBAC policy for Configuration domain.
 *
 * Permissions are stored on the user or their role within the establishment.
 * Users with role "admin" or "manager" can manage all configuration.
 * Users with specific configuration permissions can manage their area.
 */
final class ConfigurationPolicy
{
    use HandlesAuthorization;

    /**
     * Admin and manager roles can manage all configuration.
     */
    /**
     * `admin`/`manager` ne sont pas des slugs de rôle réels (voir
     * `EstablishmentRole` — les rôles d'administration d'un
     * établissement sont `administrator`/`director`). Cette
     * vérification a toujours échoué en pratique, bloquant tout
     * accès en écriture au module M6 pour un administrateur ou un
     * directeur d'établissement réel — trouvé par vérification
     * navigateur réelle (Chantier 30), corrigé pour correspondre à
     * la fiche M06 « Rôles et permissions ».
     */
    private function isManager(User $user, string $establishmentId): bool
    {
        return $user->hasRoleOnEstablishment('administrator', $establishmentId)
            || $user->hasRoleOnEstablishment('director', $establishmentId);
    }

    /**
     * Check if user has a specific configuration permission.
     */
    private function hasConfigPermission(User $user, string $establishmentId, string $permission): bool
    {
        if ($this->isManager($user, $establishmentId)) {
            return true;
        }

        return $user->hasPermissionOnEstablishment($permission, $establishmentId);
    }

    public function viewAnyTax(User $user, string $establishmentId): bool
    {
        return $this->hasConfigPermission($user, $establishmentId, 'configuration.view');
    }

    public function viewTax(User $user, Tax $tax): bool
    {
        return $this->hasConfigPermission($user, $tax->establishment_id, 'configuration.view');
    }

    public function createTax(User $user, string $establishmentId): bool
    {
        return $this->hasConfigPermission($user, $establishmentId, 'configuration.tax.manage');
    }

    public function updateTax(User $user, Tax $tax): bool
    {
        return $this->hasConfigPermission($user, $tax->establishment_id, 'configuration.tax.manage');
    }

    public function deleteTax(User $user, Tax $tax): bool
    {
        return $this->hasConfigPermission($user, $tax->establishment_id, 'configuration.tax.manage');
    }

    public function viewAnyCurrency(User $user, string $establishmentId): bool
    {
        return $this->hasConfigPermission($user, $establishmentId, 'configuration.view');
    }

    public function createCurrency(User $user, string $establishmentId): bool
    {
        return $this->hasConfigPermission($user, $establishmentId, 'configuration.currency.manage');
    }

    public function updateCurrency(User $user, Currency $currency): bool
    {
        return $this->hasConfigPermission($user, $currency->establishment_id, 'configuration.currency.manage');
    }

    public function deleteCurrency(User $user, Currency $currency): bool
    {
        return $this->hasConfigPermission($user, $currency->establishment_id, 'configuration.currency.manage');
    }

    public function viewAnyRatePeriod(User $user, string $establishmentId): bool
    {
        return $this->hasConfigPermission($user, $establishmentId, 'configuration.view');
    }

    public function createRatePeriod(User $user, string $establishmentId): bool
    {
        return $this->hasConfigPermission($user, $establishmentId, 'configuration.rates.manage');
    }

    public function updateRatePeriod(User $user, RatePeriod $ratePeriod): bool
    {
        return $this->hasConfigPermission($user, $ratePeriod->establishment_id, 'configuration.rates.manage');
    }

    public function deleteRatePeriod(User $user, RatePeriod $ratePeriod): bool
    {
        return $this->hasConfigPermission($user, $ratePeriod->establishment_id, 'configuration.rates.manage');
    }

    public function viewAnyDocumentTemplate(User $user, string $establishmentId): bool
    {
        return $this->hasConfigPermission($user, $establishmentId, 'configuration.view');
    }

    public function createDocumentTemplate(User $user, string $establishmentId): bool
    {
        return $this->hasConfigPermission($user, $establishmentId, 'configuration.templates.manage');
    }

    public function updateDocumentTemplate(User $user, DocumentTemplate $template): bool
    {
        return $this->hasConfigPermission($user, $template->establishment_id, 'configuration.templates.manage');
    }

    public function deleteDocumentTemplate(User $user, DocumentTemplate $template): bool
    {
        return $this->hasConfigPermission($user, $template->establishment_id, 'configuration.templates.manage');
    }

    public function viewAnyEmailTemplate(User $user, string $establishmentId): bool
    {
        return $this->hasConfigPermission($user, $establishmentId, 'configuration.view');
    }

    public function createEmailTemplate(User $user, string $establishmentId): bool
    {
        return $this->hasConfigPermission($user, $establishmentId, 'configuration.templates.manage');
    }

    public function updateEmailTemplate(User $user, EmailTemplate $template): bool
    {
        return $this->hasConfigPermission($user, $template->establishment_id, 'configuration.templates.manage');
    }

    public function deleteEmailTemplate(User $user, EmailTemplate $template): bool
    {
        return $this->hasConfigPermission($user, $template->establishment_id, 'configuration.templates.manage');
    }

    public function viewAnySmsTemplate(User $user, string $establishmentId): bool
    {
        return $this->hasConfigPermission($user, $establishmentId, 'configuration.view');
    }

    public function createSmsTemplate(User $user, string $establishmentId): bool
    {
        return $this->hasConfigPermission($user, $establishmentId, 'configuration.templates.manage');
    }

    public function updateSmsTemplate(User $user, SmsTemplate $template): bool
    {
        return $this->hasConfigPermission($user, $template->establishment_id, 'configuration.templates.manage');
    }

    public function deleteSmsTemplate(User $user, SmsTemplate $template): bool
    {
        return $this->hasConfigPermission($user, $template->establishment_id, 'configuration.templates.manage');
    }

    public function viewAnyWorkflow(User $user, string $establishmentId): bool
    {
        return $this->hasConfigPermission($user, $establishmentId, 'configuration.view');
    }

    public function createWorkflow(User $user, string $establishmentId): bool
    {
        return $this->hasConfigPermission($user, $establishmentId, 'configuration.workflow.manage');
    }

    public function updateWorkflow(User $user, WorkflowDefinition $workflow): bool
    {
        return $this->hasConfigPermission($user, $workflow->establishment_id, 'configuration.workflow.manage');
    }

    public function deleteWorkflow(User $user, WorkflowDefinition $workflow): bool
    {
        return $this->hasConfigPermission($user, $workflow->establishment_id, 'configuration.workflow.manage');
    }

    public function viewAnyRoleThreshold(User $user, string $establishmentId): bool
    {
        return $this->isManager($user, $establishmentId);
    }

    public function createRoleThreshold(User $user, string $establishmentId): bool
    {
        return $this->isManager($user, $establishmentId);
    }

    public function updateRoleThreshold(User $user, RoleThreshold $threshold): bool
    {
        return $this->isManager($user, $threshold->establishment_id);
    }

    public function deleteRoleThreshold(User $user, RoleThreshold $threshold): bool
    {
        return $this->isManager($user, $threshold->establishment_id);
    }
}
