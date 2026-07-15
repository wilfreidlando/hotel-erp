import createNextIntlPlugin from "next-intl/plugin";

const withNextIntl = createNextIntlPlugin("./i18n/request.ts");

/** @type {import('next').NextConfig} */
const nextConfig = {
  experimental: {
    // React 19 stable features
    optimizePackageImports: ["lucide-react", "@hotel-erp/ui"],
  },
  transpilePackages: ["@hotel-erp/ui", "@hotel-erp/api-client", "@hotel-erp/powersync-schema", "@hotel-erp/domain-types"],
  // PWA support — Service Worker response headers.
  //   • Cache-Control: never let an intermediary cache the SW body
  //     (browsers must always revalidate so an updated /sw.js takes
  //     effect on the next page load).
  //   • Service-Worker-Allowed: / extends the SW's scope above its
  //     own directory so we can register it at /sw.js and claim the
  //     whole site (required for NavigationRoute to intercept every
  //     page request).
  // The SW source itself lives in public/sw.js and is served as a
  // static file; Workbox is loaded from the CDN at runtime.
  headers: async () => [
    {
      source: "/sw.js",
      headers: [
        { key: "Cache-Control", value: "public, max-age=0, must-revalidate" },
        { key: "Service-Worker-Allowed", value: "/" },
      ],
    },
  ],
};

export default withNextIntl(nextConfig);
