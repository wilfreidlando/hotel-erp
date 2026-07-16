/** @type {import('next').NextConfig} */
const nextConfig = {
  reactStrictMode: true,
  typedRoutes: true,
  transpilePackages: [
    "@hotel-erp/api-client",
    "@hotel-erp/domain-types",
    "@hotel-erp/offline",
    "@hotel-erp/state",
    "@hotel-erp/auth",
    "@hotel-erp/query",
    "@hotel-erp/config",
    "@hotel-erp/utils",
    "@hotel-erp/repositories",
    "@journeyapps/wa-sqlite",
  ],
  turbopack: {},
};

export default nextConfig;
