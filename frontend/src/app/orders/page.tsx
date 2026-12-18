"use client";

import React, { useEffect, useState } from "react";
import Link from "next/link";
import { Navbar } from "@/components/Navbar";
import { Footer } from "@/components/Footer";
import api from "@/lib/axios";
import { formatRupiah } from "@/lib/whatsapp";

interface OrderRecord {
  id: number;
  order_number: string;
  status: string;
  total_amount: string;
  created_at: string;
  tenant?: { name: string };
  items?: Array<{ id: number; product_name: string; quantity: number; subtotal: string }>;
}

export default function OrdersPage() {
  const [orders, setOrders] = useState<OrderRecord[]>([]);
  const [hasToken, setHasToken] = useState(false);

  useEffect(() => {
    const token = localStorage.getItem("tefa_token");
    if (!token) return;
    setHasToken(true);
    api
      .get("/orders", { headers: { Authorization: `Bearer ${token}` } })
      .then((res) => setOrders(res.data.data?.data || []))
      .catch(() => {});
  }, []);

  return (
    <div className="min-h-screen flex flex-col bg-slate-50">
      <Navbar />
      <main className="flex-1 max-w-4xl w-full mx-auto px-4 py-8">
        <h1 className="text-2xl font-bold text-slate-900 mb-4">Riwayat Pesanan TEFA Polinela</h1>
        {!hasToken ? (
          <div className="bg-white p-6 rounded-2xl border border-slate-200 text-sm text-slate-600">
            Silakan{" "}
            <Link href="/login" className="text-emerald-700 font-semibold hover:underline">
              masuk ke akun Anda
            </Link>{" "}
            untuk melihat riwayat transaksi pesanan.
          </div>
        ) : orders.length === 0 ? (
          <div className="bg-white p-6 rounded-2xl border border-slate-200 text-sm text-slate-600">
            Belum ada pesanan tercatat.
          </div>
        ) : (
          <div className="space-y-4">
            {orders.map((order) => (
              <div key={order.id} className="bg-white p-5 rounded-2xl border border-slate-200">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div>
                    <p className="font-bold text-slate-900">{order.order_number}</p>
                    <p className="text-xs text-slate-500">{order.tenant?.name}</p>
                  </div>
                  <span className="px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 uppercase">
                    {order.status}
                  </span>
                </div>
                <div className="mt-3 border-t border-slate-100 pt-3 space-y-1 text-sm text-slate-600">
                  {order.items?.map((item) => (
                    <div key={item.id} className="flex justify-between">
                      <span>
                        {item.product_name} × {item.quantity}
                      </span>
                      <span>{formatRupiah(Number(item.subtotal))}</span>
                    </div>
                  ))}
                </div>
                <div className="mt-3 pt-2 border-t border-slate-100 flex justify-between font-bold text-slate-900">
                  <span>Total</span>
                  <span>{formatRupiah(Number(order.total_amount))}</span>
                </div>
              </div>
            ))}
          </div>
        )}
      </main>
      <Footer />
    </div>
  );
}
