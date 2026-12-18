"use client";

import React, { useState } from "react";
import Link from "next/link";
import { Navbar } from "@/components/Navbar";
import { Footer } from "@/components/Footer";
import api from "@/lib/axios";

export default function AssistantPage() {
  const [prompt, setPrompt] = useState("");
  const [answer, setAnswer] = useState<string | null>(null);
  const [quota, setQuota] = useState<number | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);

  const handleAsk = async (e: React.FormEvent) => {
    e.preventDefault();
    const token = localStorage.getItem("tefa_token");
    if (!token) {
      setError("Silakan masuk terlebih dahulu untuk menggunakan Asisten AI.");
      return;
    }

    setLoading(true);
    setError(null);
    try {
      const res = await api.post(
        "/ai/ask",
        { prompt },
        { headers: { Authorization: `Bearer ${token}` } }
      );
      setAnswer(res.data.answer);
      setQuota(res.data.quota_remaining);
    } catch (err: unknown) {
      const msg =
        (err as { response?: { data?: { message?: string } } })?.response?.data?.message ||
        "Gagal memproses pertanyaan.";
      setError(msg);
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="min-h-screen flex flex-col bg-slate-50">
      <Navbar />
      <main className="flex-1 max-w-3xl w-full mx-auto px-4 py-8">
        <div className="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200 shadow-sm">
          <h1 className="text-2xl font-bold text-slate-900">Asisten AI Katalog TEFA Polinela</h1>
          <p className="text-sm text-slate-500 mt-1">
            Tanyakan informasi produk, stok, dan harga sesuai hak akses Anda (data sensitif disamarkan otomatis).
          </p>

          {error && (
            <div className="mt-4 p-3 rounded-xl bg-red-50 border border-red-200 text-sm text-red-700">
              {error}{" "}
              <Link href="/login" className="font-semibold underline">
                Masuk
              </Link>
            </div>
          )}

          <form onSubmit={handleAsk} className="mt-6 flex gap-2">
            <input
              type="text"
              required
              value={prompt}
              onChange={(e) => setPrompt(e.target.value)}
              placeholder="Contoh: Ada produk kopi atau roti apa saja?"
              className="flex-1 px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
            />
            <button
              type="submit"
              disabled={loading}
              className="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-sm cursor-pointer disabled:opacity-60"
            >
              {loading ? "Mencari..." : "Tanya AI"}
            </button>
          </form>

          {answer && (
            <div className="mt-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-sm text-slate-800">
              <p>{answer}</p>
              {quota !== null && (
                <p className="mt-2 text-xs text-emerald-700 font-semibold">
                  Sisa kuota harian: {quota} pertanyaan
                </p>
              )}
            </div>
          )}
        </div>
      </main>
      <Footer />
    </div>
  );
}
