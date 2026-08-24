"use client";

import * as React from "react";
import { Users, Mail, UserPlus, ShieldCheck, CheckCircle2, Eye, EyeOff, X, AlertCircle, KeyRound, Lock, Crown, Briefcase, LifeBuoy, Banknote, Wrench } from "lucide-react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { cn } from "@hotel-erp/utils";
import {
  PageHeader,
  Card,
  CardContent,
  PageSpinner,
  EmptyState,
  Badge,
  Button,
  Modal,
  Field,
  Input,
  Select,
  useToast,
  Spinner,
  ConfirmDialog,
} from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { useSessionContext } from "@/application/session/session-provider";
import { useHasPermission } from "@/application/rbac/usePermission";
import { usePlatformRoles } from "@/features/platform/use-platform";
import {
  useInviteVendorStaff,
  useRevokeVendorStaff,
  useUpdateVendorRole,
  useVendorStaffList,
} from "./use-vendor-team";
import {
  VENDOR_ROLE_DESCRIPTION,
  VENDOR_ROLE_LABEL,
  VENDOR_ROLE_VALUES,
  type VendorRoleValue,
  type VendorStaffMember,
} from "@hotel-erp/domain-types";

/**
 * SA-É13 — un membre plateforme peut désormais détenir soit un rôle
 * catalogue (`vendor_role`), soit un rôle personnalisé composé sur
 * `/platform/roles`. Les deux sélecteurs de rôle (invitation,
 * changement) fusionnent les deux listes ; la valeur choisie encode
 * laquelle des deux (préfixe `catalog:`/`custom:`) pour que le point
 * de soumission sache quel champ envoyer à l'API.
 */
type RoleChoice = { value: string; label: string; description?: string };

function useRoleChoices(): RoleChoice[] {
  const { data } = usePlatformRoles();
  const catalog: RoleChoice[] = VENDOR_ROLE_VALUES.map((r) => ({
    value: `catalog:${r}`,
    label: VENDOR_ROLE_LABEL[r],
    description: VENDOR_ROLE_DESCRIPTION[r],
  }));
  const custom: RoleChoice[] = (data ?? [])
    .filter((r) => r.is_custom)
    .map((r) => ({ value: `custom:${r.id}`, label: r.name, description: r.description ?? undefined }));
  return [...catalog, ...custom];
}

function parseRoleChoice(choice: string): { vendor_role: VendorRoleValue } | { role_id: string } {
  if (choice.startsWith("custom:")) {
    return { role_id: choice.slice("custom:".length) };
  }
  return { vendor_role: choice.slice("catalog:".length) as VendorRoleValue };
}

/**
 * /platform/team — vendor staff management (Sprint 6B-2).
 *
 * Chantier 26 (SA-É13) : gardé par `require.permission:platform.team.*`
 * côté route — un membre détenant un rôle personnalisé avec ces
 * permissions peut agir aussi, pas seulement `super_admin`. Le front
 * gate ses actions par `useHasPermission`, pas par un rôle figé.
 *
 * Operations:
 *   - List all vendor staff (paginated)
 *   - Invite a new member (Sheet with email + name + role + password)
 *   - Change a member's role (inline Select)
 *   - Revoke (delete) — strips vendor privileges
 */
export default function PlatformTeamPage() {
  const { session, hydrated } = useSessionContext();
  const { data, isLoading, error } = useVendorStaffList();
  const [openInvite, setOpenInvite] = React.useState(false);
  const toast = useToast();

  // SA-É13 : gating par permission réelle plutôt que par le champ
  // `vendor_role` figé — un membre détenant `platform.team.*` via un
  // rôle personnalisé doit pouvoir agir aussi, pas seulement
  // `super_admin`. Les routes backend sont déjà gardées ainsi
  // (`require.permission:platform.team.*`) : ceci aligne le front.
  const canInvite = useHasPermission("platform.team.invite");
  const canUpdateRole = useHasPermission("platform.team.update_role");
  const canRevoke = useHasPermission("platform.team.revoke");
  const currentUserRole = session?.user.vendor_role ?? null;
  const currentUserId = session?.user.id;

  if (!hydrated) {
    return <PageSpinner label="Chargement…" />;
  }
  if (error) {
    return (
      <EmptyState
        icon={<AlertCircle className="h-6 w-6" />}
        title="Accès refusé"
        description="Cette page est réservée aux super_admins. Contactez un administrateur plateforme pour qu'il vous attribue ce rôle."
      />
    );
  }

  const items: VendorStaffMember[] = data?.data ?? [];
  const counts = VENDOR_ROLE_VALUES.reduce<Record<VendorRoleValue, number>>(
    (acc, role) => ({ ...acc, [role]: 0 }),
    { super_admin: 0, commercial_editor: 0, support_platform: 0, finance_editor: 0, engineering_platform: 0 },
  );
  for (const m of items) {
    // SA-É13 : `vendor_role` est désormais `null` pour un membre
    // détenant un rôle personnalisé — cette grille ne compte que les
    // 5 rôles catalogue par construction.
    if (m.vendor_role !== null && m.vendor_role in counts) {
      counts[m.vendor_role] = (counts[m.vendor_role] ?? 0) + 1;
    }
  }

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Équipe plateforme"
        title="Équipe Maison"
        description="Les membres de l'équipe plateforme qui opèrent le SaaS. Ajoutez vos commerciaux, support, finance et ingénieurs."
        actions={
          canInvite ? (
            <Button
              variant="gold"
              leftIcon={<UserPlus className="h-4 w-4" />}
              onClick={() => setOpenInvite(true)}
            >
              Inviter un membre
            </Button>
          ) : (
            <Badge variant="muted">
              Lecture seule{currentUserRole ? ` — rôle ${currentUserRole}` : ""}
            </Badge>
          )
        }
      />

      <div className="grid grid-cols-2 gap-3 sm:grid-cols-5">
        {VENDOR_ROLE_VALUES.map((role) => (
          <RoleStatCard key={role} role={role} count={counts[role]} />
        ))}
      </div>

      {isLoading && <PageSpinner label="Chargement de l'équipe…" />}
      {!isLoading && items.length === 0 && (
        <EmptyState
          icon={<Users className="h-6 w-6" />}
          title="Aucun membre plateforme"
          description="Invitez votre premier collaborateur pour commencer."
        />
      )}
      {!isLoading && items.length > 0 && (
        <Card>
          <CardContent className="p-0">
            <ul className="divide-y divide-ink-100">
              {items.map((m) => (
                <TeamMemberRow
                  key={m.id}
                  member={m}
                  isCurrentUser={m.id === currentUserId}
                  canUpdateRole={canUpdateRole}
                  canRevoke={canRevoke}
                />
              ))}
            </ul>
          </CardContent>
        </Card>
      )}

      {canInvite && (
        <InviteStaffSheet
          open={openInvite}
          onClose={() => setOpenInvite(false)}
          onSuccess={() => {
            setOpenInvite(false);
            toast.success("Invitation envoyée.");
          }}
        />
      )}
    </div>
  );
}

function RoleStatCard({
  role,
  count,
}: {
  role: VendorRoleValue;
  count: number;
}) {
  const Icon =
    role === "super_admin"
      ? Crown
      : role === "commercial_editor"
        ? Briefcase
        : role === "support_platform"
          ? LifeBuoy
          : role === "finance_editor"
            ? Banknote
            : Wrench;
  return (
    <div className="rounded-lg border border-ink-100 bg-canvas p-3">
      <div className="flex items-center gap-2">
        <Icon className="h-4 w-4 text-gold-600" aria-hidden />
        <p className="text-[10px] font-medium uppercase tracking-[0.2em] text-ink-500">
          {VENDOR_ROLE_LABEL[role]}
        </p>
      </div>
      <p className="mt-2 font-display text-2xl text-ink-900">{count}</p>
    </div>
  );
}

function TeamMemberRow({
  member,
  isCurrentUser,
  canUpdateRole,
  canRevoke,
}: {
  member: VendorStaffMember;
  isCurrentUser: boolean;
  canUpdateRole: boolean;
  canRevoke: boolean;
}) {
  const update = useUpdateVendorRole();
  const revoke = useRevokeVendorStaff();
  const roleChoices = useRoleChoices();
  const [editing, setEditing] = React.useState(false);
  const [revoking, setRevoking] = React.useState(false);
  const currentChoice = member.vendor_role
    ? `catalog:${member.vendor_role}`
    : member.platform_role
      ? `custom:${member.platform_role.id}`
      : "";
  const [pendingChoice, setPendingChoice] = React.useState(currentChoice);

  const handleRoleChange = () => {
    if (pendingChoice === currentChoice || pendingChoice === "") {
      setEditing(false);
      return;
    }
    update.mutate(
      { id: member.id, input: parseRoleChoice(pendingChoice) },
      { onSuccess: () => setEditing(false) },
    );
  };

  const handleRevoke = () => setRevoking(true);

  const roleIcon =
    member.vendor_role === "super_admin"
      ? Crown
      : member.vendor_role === "commercial_editor"
        ? Briefcase
        : member.vendor_role === "support_platform"
          ? LifeBuoy
          : member.vendor_role === "finance_editor"
            ? Banknote
            : member.vendor_role === "engineering_platform"
              ? Wrench
              : ShieldCheck;
  const roleLabel = member.vendor_role
    ? VENDOR_ROLE_LABEL[member.vendor_role]
    : (member.platform_role?.name ?? "Rôle personnalisé");
  const roleDescription = member.vendor_role
    ? VENDOR_ROLE_DESCRIPTION[member.vendor_role]
    : member.platform_role?.name;

  return (
    <li className="flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between">
      <div className="flex items-center gap-3 min-w-0">
        <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-ink-900 text-gold-500 text-sm font-medium">
          {member.name
            .split(/\s+/)
            .slice(0, 2)
            .map((p) => p[0]?.toUpperCase() ?? "")
            .join("")}
        </div>
        <div className="min-w-0 flex-1">
          <div className="flex items-center gap-2">
            <p className="truncate font-medium text-ink-900">{member.name}</p>
            {isCurrentUser && <Badge variant="gold">Vous</Badge>}
          </div>
          <p className="mt-0.5 flex items-center gap-1 truncate text-xs text-ink-500">
            <Mail className="h-3 w-3 shrink-0" aria-hidden />
            <span className="truncate">{member.email}</span>
          </p>
          <p className="mt-1 text-[10px] text-ink-400">
            {member.last_login_at
              ? `Dernière connexion : ${member.last_login_at.slice(0, 10)}`
              : "Jamais connecté"}{" "}
            · MFA {member.mfa_enabled ? "activé" : "désactivé"}
          </p>
        </div>
      </div>

      <div className="flex items-center gap-3">
        {editing ? (
          <>
            <Select
              value={pendingChoice}
              onChange={(e) => setPendingChoice(e.target.value)}
              className="w-56"
              disabled={update.isPending}
            >
              {roleChoices.map((r) => (
                <option key={r.value} value={r.value}>
                  {r.label}
                </option>
              ))}
            </Select>
            <Button
              variant="primary"
              size="sm"
              onClick={handleRoleChange}
              isLoading={update.isPending}
              leftIcon={
                update.isPending ? (
                  <Spinner size={14} className="shrink-0" />
                ) : (
                  <CheckCircle2 className="h-3.5 w-3.5" />
                )
              }
            >
              Enregistrer
            </Button>
            <Button
              variant="ghost"
              size="sm"
              onClick={() => {
                setEditing(false);
                setPendingChoice(currentChoice);
              }}
            >
              Annuler
            </Button>
          </>
        ) : (
          <>
            <span
              className="inline-flex items-center gap-1.5 rounded-full border border-gold-200 bg-gold-50 px-2.5 py-1 text-xs font-medium text-gold-800"
              title={roleDescription}
            >
              {React.createElement(roleIcon, {
                className: "h-3 w-3",
                "aria-hidden": true,
              })}
              {roleLabel}
            </span>
            {canUpdateRole && (
              <Button
                variant="outline"
                size="sm"
                onClick={() => setEditing(true)}
              >
                Modifier
              </Button>
            )}
            {canRevoke && !isCurrentUser && (
              <Button
                variant="ghost"
                size="sm"
                onClick={handleRevoke}
                isLoading={revoke.isPending}
                leftIcon={<X className="h-3.5 w-3.5" />}
              >
                Retirer
              </Button>
            )}
          </>
        )}
      </div>

      <ConfirmDialog
        open={revoking}
        title="Retirer ce membre de l'équipe ?"
        description={`${member.name} perdra ses accès à la plateforme. Cette action ne supprime pas l'historique d'audit.`}
        confirmLabel="Retirer"
        variant="destructive"
        loading={revoke.isPending}
        onConfirm={() => {
          revoke.mutate(member.id);
          setRevoking(false);
        }}
        onClose={() => setRevoking(false)}
      />
    </li>
  );
}

// ---- Invite sheet ---------------------------------------------------------

const inviteSchema = z.object({
  email: z.string().email("Email invalide").max(191),
  name: z.string().min(2, "2 caractères minimum").max(128),
  // SA-É13 : encode soit `catalog:<vendor_role>`, soit `custom:<role_id>`
  // — voir `parseRoleChoice`.
  role_choice: z.string().min(1, "Sélectionnez un rôle"),
  password: z
    .string()
    .min(12, "12 caractères minimum")
    .regex(/[a-z]/, "Une minuscule requise")
    .regex(/[A-Z]/, "Une majuscule requise")
    .regex(/[0-9]/, "Un chiffre requis")
    .regex(/[^A-Za-z0-9]/, "Un symbole requis"),
  locale: z.enum(["fr", "en", "es", "de", "it", "pt"]).optional(),
});
type InviteValues = z.infer<typeof inviteSchema>;

function InviteStaffSheet({
  open,
  onClose,
  onSuccess,
}: {
  open: boolean;
  onClose: () => void;
  onSuccess: () => void;
}) {
  const invite = useInviteVendorStaff();
  const [showPwd, setShowPwd] = React.useState(false);
  const {
    register,
    handleSubmit,
    reset,
    watch,
    formState: { errors },
  } = useForm<InviteValues>({
    resolver: zodResolver(inviteSchema),
    defaultValues: {
      email: "",
      name: "",
      role_choice: "catalog:commercial_editor",
      password: "",
      locale: "fr",
    },
  });
  const roleChoices = useRoleChoices();

  React.useEffect(() => {
    if (open) {
      reset({
        email: "",
        name: "",
        role_choice: "catalog:commercial_editor",
        password: "",
        locale: "fr",
      });
    }
  }, [open, reset]);

  const selectedRoleChoice = watch("role_choice");
  const selectedRoleDescription = roleChoices.find((r) => r.value === selectedRoleChoice)?.description;

  const onSubmit = handleSubmit((values) => {
    invite.mutate(
      {
        email: values.email.trim(),
        name: values.name.trim(),
        password: values.password,
        locale: values.locale ?? null,
        ...parseRoleChoice(values.role_choice),
      },
      { onSuccess },
    );
  });

  return (
    <Modal size="lg"
      open={open}
      onClose={onClose}
      title="Inviter un membre de l'équipe plateforme"
    >
      <form onSubmit={onSubmit} className="flex flex-col gap-5 px-6 pb-8 pt-2">
        <p className="text-sm text-ink-500">
          Le membre recevra un email avec ses identifiants. Il devra changer
          son mot de passe à la première connexion.
        </p>

        <Field label="Adresse e-mail professionnelle" required error={errors.email?.message}>
          <div className="relative">
            <Mail
              className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400"
              aria-hidden
            />
            <Input
              {...register("email")}
              type="email"
              autoComplete="email"
              placeholder="camille@maison-app.com"
              className="pl-9"
              invalid={!!errors.email}
            />
          </div>
        </Field>

        <Field label="Nom complet" required error={errors.name?.message}>
          <div className="relative">
            <Users
              className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400"
              aria-hidden
            />
            <Input
              {...register("name")}
              autoComplete="name"
              placeholder="Camille Martin"
              className="pl-9"
              invalid={!!errors.name}
            />
          </div>
        </Field>

        <Field label="Rôle" required error={errors.role_choice?.message}>
          <div className="space-y-2">
            <Select
              {...register("role_choice")}
              className="w-full"
              invalid={!!errors.role_choice}
            >
              {roleChoices.map((r) => (
                <option key={r.value} value={r.value}>
                  {r.label}
                </option>
              ))}
            </Select>
            {selectedRoleDescription && (
              <p className="text-xs text-ink-500">{selectedRoleDescription}</p>
            )}
          </div>
        </Field>

        <Field
          label="Mot de passe initial"
          required
          error={errors.password?.message}
          hint="12+ caractères avec majuscule, minuscule, chiffre et symbole."
        >
          <div className="relative">
            <Lock
              className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400"
              aria-hidden
            />
            <Input
              {...register("password")}
              type={showPwd ? "text" : "password"}
              autoComplete="new-password"
              className="pl-9 pr-10"
              placeholder="••••••••••••"
              invalid={!!errors.password}
            />
            <button
              type="button"
              onClick={() => setShowPwd((v) => !v)}
              className="absolute right-3 top-1/2 -translate-y-1/2 text-ink-400 hover:text-ink-700"
              aria-label={
                showPwd ? "Masquer le mot de passe" : "Afficher le mot de passe"
              }
            >
              {showPwd ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
            </button>
          </div>
        </Field>

        <Field label="Langue">
          <Select {...register("locale")} className="w-full">
            <option value="fr">Français</option>
            <option value="en">English</option>
            <option value="es">Español</option>
            <option value="de">Deutsch</option>
            <option value="it">Italiano</option>
            <option value="pt">Português</option>
          </Select>
        </Field>

        <div className="flex items-center gap-2 rounded-md border border-ink-100 bg-canvas-subtle/40 p-3 text-[11px] text-ink-600">
          <ShieldCheck className="h-4 w-4 shrink-0 text-gold-600" aria-hidden />
          <p>
            L&apos;invité sera automatiquement marqué comme platform admin
            (MFA recommandé). Vous pourrez changer son rôle ou le retirer
            depuis cette page.
          </p>
        </div>

        {invite.isError && (
          <Badge variant="danger">
            {friendlyApiMessage(invite.error, "l'envoi de l'invitation")}
          </Badge>
        )}

        <div className="flex items-center justify-end gap-2 border-t border-ink-100 pt-4">
          <Button type="button" variant="ghost" size="sm" onClick={onClose}>
            Annuler
          </Button>
          <Button
            type="submit"
            variant="gold"
            size="md"
            isLoading={invite.isPending}
            leftIcon={
              invite.isPending ? (
                <Spinner size={14} className="shrink-0" />
              ) : (
                <KeyRound className="h-4 w-4" />
              )
            }
          >
            {invite.isPending ? "Création…" : "Créer le compte"}
          </Button>
        </div>
      </form>
    </Modal>
  );
}
