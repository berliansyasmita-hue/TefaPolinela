"use client";

import React, { useEffect, useState } from "react";
import Link from "next/link";
import { Navbar } from "@/components/Navbar";
import { Footer } from "@/components/Footer";
import api from "@/lib/axios";

interface SessionItem {
  id: number;
  device_name: string;
  ip_address: string;
  is_trusted: boolean;
  revoked_at: string | null;
}

interface LoginLogItem {
  id: number;
  identifier: string;
  ip_address: string;
  status: string;
  created_at: string;
}

export default function ProfilePage() {
  const [user, setUser] = useState<{ name: string; email: string; two_factor_enabled?: boolean } | null>(null);
  const [sessions, setSessions] = useState<SessionItem[]>([]);
  const [logs, setLogs] = useState<LoginLogItem[]>([]);
  const [maskedNik, setMaskedNik] = useState<string | null>(null);
  const [nikInput, setNikInput] = useState("");
  const [message, setMessage] = useState<string | null>(null);

  useEffect(() => {
    const token = localStorage.getItem("tefa_token");
    if (!token) return;
    const headers = { Authorization: `Bearer ${token}` };

    api.get("/auth/me", { headers }).then((r) => setUser(r.data.user)).catch(() => {});
    api.get("/auth/sessions", { headers }).then((r) => setSessions(r.data.sessions || [])).catch(() => {});
    api.get("/auth/login-history", { headers }).then((r) => setLogs(r.data.logs || [])).catch(() => {});
    api.get("/ux/pii", { headers }).then((r) => setMaskedNik(r.data.masked_nik)).catch(() => {});
  }, []);

  const handleSavePii = async (e: React.FormEvent) => {
    e.preventDefault();
    const token = localStorage.getItem("tefa_token");
    if (!token) return;
    const res = await api.post(
      "/ux/pii",
      { nik: nikInput },
      { headers: { Authorization: `Bearer ${token}` } }
    );
    setMaskedNik(res.data.masked_nik);
    setNikInput("");
    setMessage("NIK terenkripsi berhasil disimpan.");
  };

  const handleLogoutAll = async () => {
    const token = localStorage.getItem("tefa_token");
    if (!token) return;
    await api.post("/auth/logout-all", {}, { headers: { Authorization: `Bearer ${token}` } });
    localStorage.removeItem("tefa_token");
    localStorage.removeItem("tefa_user");
    setUser(null);
    setMessage("Semua sesi telah diakhiri.");
  };

  return (
    <div className="min-h-screen flex flex-col bg-slate-50">
      <Navbar />
      <main className="flex-1 max-w-4xl w-full mx-auto px-4 py-8 space-y-6">
        <div className="flex items-center justify-between">
          <h1 className="text-2xl font-bold text-slate-900">Profil & Keamanan Akun</h1>
          {user && (
            <button
              type="button"
              onClick={handleLogoutAll}
              className="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-semibold cursor-pointer"
            >
              Keluar dari Semua Perangkat
            </button>
          )}
        </div>

        {message && (
          <div className="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-sm text-emerald-700">
            {message}
          </div>
        )}

        {!user ? (
          <div className="bg-white p-6 rounded-2xl border border-slate-200 text-sm text-slate-600">
            Anda belum masuk.{" "}
            <Link href="/login" className="text-emerald-700 font-semibold hover:underline">
              Masuk sekarang
            </Link>
          </div>
        ) : (
          <>
            <section className="bg-white p-6 rounded-2xl border border-slate-200 space-y-2">
              <h2 className="font-bold text-slate-900">Informasi Akun</h2>
              <p className="text-sm text-slate-600">Nama: {user.name}</p>
              <p className="text-sm text-slate-600">Email: {user.email}</p>
              <p className="text-sm text-slate-600">
                NIK Terenkripsi (Masking): {maskedNik ?? "Belum diisi"}
              </p>
              <form onSubmit={handleSavePii} className="pt-2 flex gap-2">
                <input
                  type="text"
                  value={nikInput}
                  onChange={(e) => setNikInput(e.target.value)}
                  placeholder="Masukkan NIK (akan dienkripsi)"
                  className="px-3 py-2 rounded-xl border border-slate-200 text-sm flex-1"
                />
                <button
                  type="submit"
                  className="px-4 py-2 rounded-xl bg-emerald-700 text-white text-sm font-semibold cursor-pointer"
                >
                  Simpan Terenkripsi
                </button>
              </form>
            </section>

            <section className="bg-white p-6 rounded-2xl border border-slate-200">
              <h2 className="font-bold text-slate-900 mb-3">Sesi & Perangkat Aktif</h2>
              <div className="space-y-2 text-xs text-slate-600">
                {sessions.map((s) => (
                  <div key={s.id} className="p-3 rounded-xl bg-slate-50 flex justify-between">
                    <span>
                      {s.device_name} · {s.ip_address} {s.is_trusted ? "(Tepercaya)" : ""}
                    </span>
                    <span>{s.revoked_at ? "Dicabut" : "Aktif"}</span>
                  </div>
                ))}
              </div>
            </section>

            <section className="bg-white p-6 rounded-2xl border border-slate-200">
              <h2 className="font-bold text-slate-900 mb-3">Riwayat Masuk Terbaru</h2>
              <div className="space-y-2 text-xs text-slate-600">
                {logs.slice(0, 10).map((log) => (
                  <div key={log.id} className="p-2.5 rounded-lg bg-slate-50 flex justify-between">
                    <span>{log.identifier} ({log.ip_address})</span>
                    <span className="font-semibold uppercase">{log.status}</span>
                  </div>
                ))}
              </div>
            </section>
          </>
        )}
      </main>
      <Footer />
    </div>
  );
}
