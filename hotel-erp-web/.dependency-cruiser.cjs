{
  "$schema": "https://json.schemastore.org/dependency-cruiser-config",
  "version": "16.0.0",
  "_comment": "Architecture boundaries enforced in CI per ADR-0014. Warnings in iteration 0, errors from iteration 7 onward.",
  "doNotFollow": {
    "path": "node_modules"
  },
  "options": {
    "tsConfig": {
      "fileName": "tsconfig.base.json"
    },
    "enhancedResolveOptions": {
      "exportsFields": ["exports"],
      "conditionNames": ["import", "require", "node", "default"]
    }
  },
  "forbidden": [
    {
      "name": "no-cross-feature-imports",
      "severity": "warn",
      "comment": "Two features in apps/app/src/features must not import each other directly. Cross-feature code lives in shared packages or in presentation/.",
      "from": {
        "path": "^apps/app/src/features/([^/]+)/.*"
      },
      "to": {
        "path": "^apps/app/src/features/([^/]+)/.*",
        "pathNot": "^apps/app/src/features/$1/.*"
      }
    },
    {
      "name": "no-power-sync-in-app",
      "severity": "warn",
      "comment": "Only packages/offline may import @powersync/web. App code must go through the repository abstractions.",
      "from": {
        "path": "^apps/app/.*"
      },
      "to": {
        "path": "^@powersync/.*"
      }
    },
    {
      "name": "no-api-client-in-app-features",
      "severity": "warn",
      "comment": "Features consume data via packages/repositories, not via the raw api-client.",
      "from": {
        "path": "^apps/app/src/features/.*"
      },
      "to": {
        "path": "^@hotel-erp/api-client$"
      }
    },
    {
      "name": "no-react-in-domain",
      "severity": "warn",
      "comment": "domain-types and per-feature domain/* must be framework-agnostic.",
      "from": {
        "path": "^apps/app/src/features/.*/domain/.*"
      },
      "to": {
        "path": "^(react|react-dom|next(/.*)?)$"
      }
    },
    {
      "name": "no-cross-app-package-imports",
      "severity": "warn",
      "comment": "packages/* must not import from apps/app/.",
      "from": {
        "path": "^packages/.*"
      },
      "to": {
        "path": "^apps/.*"
      }
    },
    {
      "name": "no-cross-portal-imports-platform",
      "severity": "warn",
      "comment": "P14 / ADR-0031. Le portail éditeur (apps/app/app/platform/) ne peut importer directement d'un autre portail. Le partage passe par packages/* ou apps/app/src/presentation/.",
      "from": { "path": "^apps/app/app/platform/.*" },
      "to":   { "path": "^apps/app/app/(group|\\((backoffice|terminal)\\))/.*" }
    },
    {
      "name": "no-cross-portal-imports-group",
      "severity": "warn",
      "comment": "P14 / ADR-0031. Le portail groupe (apps/app/app/group/) ne peut importer directement d'un autre portail. Le partage passe par packages/* ou apps/app/src/presentation/.",
      "from": { "path": "^apps/app/app/group/.*" },
      "to":   { "path": "^apps/app/app/(platform|\\((backoffice|terminal)\\))/.*" }
    },
    {
      "name": "no-cross-portal-imports-backoffice",
      "severity": "warn",
      "comment": "P14 / ADR-0031. Le portail back-office (apps/app/app/(backoffice)/) ne peut importer directement d'un autre portail. Le partage passe par packages/* ou apps/app/src/presentation/.",
      "from": { "path": "^apps/app/app/\\(backoffice\\)/.*" },
      "to":   { "path": "^apps/app/app/(platform|group|\\(terminal\\))/.*" }
    },
    {
      "name": "no-cross-portal-imports-terminal",
      "severity": "warn",
      "comment": "P14 / ADR-0031. Le portail terminal (apps/app/app/(terminal)/) ne peut importer directement d'un autre portail. Le partage passe par packages/* ou apps/app/src/presentation/.",
      "from": { "path": "^apps/app/app/\\(terminal\\)/.*" },
      "to":   { "path": "^apps/app/app/(platform|group|\\(backoffice\\))/.*" }
    }
  ]
}
