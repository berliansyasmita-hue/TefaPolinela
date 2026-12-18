"use client";

import React, { useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { Navbar } from "@/components/Navbar";
import { Footer } from "@/components/Footer";
import api from "@/lib/axios";

export default function LoginPage() {
  const router = useRouter();
  const [identifier, setIdentifier] = useState("");
  const [password, setPassword] = useState("");
  const [twoFaUserId, setTwoFaUserId] = useState<number | null>(null);
  const [otpCode, setOtpCode] = useState("");
  const [statusMessage, setStatusMessage] = useState<string | null>(null);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);

  const handleLogin = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);
    setErrorMessage(null);
    setStatusMessage(null);

    try {
      const res = await api.post("/auth/login", { identifier, password });
      if (res.data.requires_2fa) {
        setTwoFaUserId(res.data.user.id);
        setStatusMessage(
          `Verifikasi 2 langkah diperlukan. Kode OTP uji: ${res.data.otp_preview ?? "(cek email)"}`
        );
      } else {
        localStorage.setItem("tefa_token", res.data.token);
        localStorage.setItem("tefa_user", JSON.stringify(res.data.user));
        router.push("/profile");
      }
    } catch (err: unknown) {
      const msg =
        (err as { response?: { data?: { message?: string } } })?.response?.data?.message ||
        "Gagal masuk. Periksa kembali kredensial Anda.";
      setErrorMessage(msg);
    } finally {
      setLoading(false);
    }
  };

  const handleVerify2fa = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!twoFaUserId) return;
    setLoading(true);
    setErrorMessage(null);

    try {
      const res = await api.post("/auth/verify-2fa", { user_id: twoFaUserId, code: otpCode });
      localStorage.setItem("tefa_token", res.data.token);
      localStorage.setItem("tefa_user", JSON.stringify(res.data.user));
      router.push("/profile");
    } catch {
      setErrorMessage("Kode OTP 2FA tidak valid atau kedaluwarsa.");
    } finally {
      setLoading(false);
    }
  };

  const handleGoogleDemo = async () => {
    setLoading(true);
    setErrorMessage(null);
    try {
      const res = await api.post("/auth/oauth/google", {
        provider_user_id: "google-polinela-demo",
        email: "mahasiswa.demo@polinela.ac.id",
        name: "Mahasiswa Polinela",
      });
      localStorage.setItem("tefa_token", res.data.token);
      localStorage.setItem("tefa_user", JSON.stringify(res.data.user));
      router.push("/profile");
    } catch {
      setErrorMessage("Gagal masuk dengan Google.");
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="min-h-screen flex flex-col bg-slate-50">
      <Navbar />
      <main className="flex-1 flex items-center justify-center px-4 py-12">
        <div className="w-full max-w-md bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
          <h1 className="text-2xl font-bold text-slate-900">Masuk Akun TEFA Polinela</h1>
          <p className="text-sm text-slate-500 mt-1">
            Gunakan email atau nama pengguna untuk mengakses pesanan dan profil Anda.
          </p>

          {errorMessage && (
            <div className="mt-4 p-3 rounded-xl bg-red-50 border border-red-200 text-sm text-red-700">
              {errorMessage}
            </div>
          )}
          {statusMessage && (
            <div className="mt-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-sm text-emerald-700">
              {statusMessage}
            </div>
          )}

          {!twoFaUserId ? (
            <form onSubmit={handleLogin} className="mt-6 space-y-4">
              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1">
                  Email atau Nama Pengguna
                </label>
                <input
                  type="text"
                  required
                  value={identifier}
                  onChange={(e) => setIdentifier(e.target.value)}
                  className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
                  placeholder="budi@polinela.ac.id"
                />
              </div>
              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1">
                  Kata Sandi
                </label>
                <input
                  type="password"
                  required
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
                  placeholder="Minimal 8 karakter"
                />
              </div>
              <button
                type="submit"
                disabled={loading}
                className="w-full py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-sm transition-colors cursor-pointer disabled:opacity-60"
              >
                {loading ? "Memproses..." : "Masuk"}
              </button>

              <button
                type="button"
                onClick={handleGoogleDemo}
                disabled={loading}
                className="w-full py-2.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold text-sm transition-colors cursor-pointer"
              >
                Masuk dengan Google (Simulasi OAuth)
              </button>
            </form>
          ) : (
            <form onSubmit={handleVerify2fa} className="mt-6 space-y-4">
              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1">
                  Kode OTP 2 Langkah
                </label>
                <input
                  type="text"
                  required
                  value={otpCode}
                  onChange={(e) => setOtpCode(e.target.value)}
                  className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
                  placeholder="6 digit kode OTP"
                />
              </div>
              <button
                type="submit"
                disabled={loading}
                className="w-full py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-sm transition-colors cursor-pointer"
              >
                Verifikasi 2FA
              </button>
            </form>
          )}

          <div className="mt-6 flex items-center justify-between text-xs text-slate-500">
            <Link href="/register" className="text-emerald-700 font-semibold hover:underline">
              Daftar Akun Baru
            </Link>
            <Link href="/" className="hover:underline">
              Kembali ke Katalog
            </Link>
          </div>
        </div>
      </main>
      <Footer />
    </div>
  );
}
