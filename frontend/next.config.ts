import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  reactCompiler: true,
  images: {
    remotePatterns: [
      // Laravel backend local (dev)
      {
        protocol: "http",
        hostname: "localhost",
        port: "8000",
        pathname: "/storage/**",
      },
      {
        protocol: "http",
        hostname: "127.0.0.1",
        port: "8000",
        pathname: "/storage/**",
      },
      // Laravel backend (production)
      {
        protocol: "https",
        hostname: "*.polinela.ac.id",
        pathname: "/storage/**",
      },
      {
        protocol: "https",
        hostname: "*.onrender.com",
        pathname: "/storage/**",
      },
      {
        protocol: "https",
        hostname: "*.up.railway.app",
        pathname: "/storage/**",
      },
      {
        protocol: "https",
        hostname: "*.vercel.app",
        pathname: "/storage/**",
      },
      // Unsplash CDN (seed data)
      {
        protocol: "https",
        hostname: "images.unsplash.com",
      },
    ],
  },
};

export default nextConfig;
