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
      "name": "no-cross-portal-imports",
      "severity": "warn",
      "comment": "Les portails éditeur / groupe / établissement / terminal sont structurellement séparés (P14, ADR-0031). Aucune route (group) ne peut importer directement d'une route (backoffice), (platform) ou (terminal), et inversement. Le partage entre portails passe par packages/* ou apps/app/src/presentation/.",
      "from": {
        "path": "^apps/app/app/\\(([^/]+)\\)/.*"
      },
      "to": {
        "path": "^apps/app/app/\\(([^/]+)\\)/.*",
        "pathNot": "^apps/app/app/\\($1\\)/.*"
      }
    }
  ]
}
