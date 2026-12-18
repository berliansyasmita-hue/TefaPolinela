"use client";

import React from "react";
import { Tenant } from "@/types";

interface TenantFilterProps {
  tenants: Tenant[];
  selectedTenant: string;
  onSelectTenant: (slug: string) => void;
}

export const TenantFilter: React.FC<TenantFilterProps> = ({
  tenants,
  selectedTenant,
  onSelectTenant,
}) => {
  return (
    <div id="prodi" className="scroll-mt-24 space-y-2.5">
      <div className="flex items-center justify-between">
        <h3 className="text-xs font-bold uppercase tracking-wider text-slate-500 flex items-center gap-2">
          <svg className="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2">
            <path strokeLinecap="round" strokeLinejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
          </svg>
          <span>Unit Prodi / Tenant TEFA</span>
        </h3>
        {selectedTenant && (
          <button
            type="button"
            onClick={() => onSelectTenant("")}
            className="text-xs text-emerald-700 hover:text-emerald-900 font-semibold underline cursor-pointer"
          >
            Reset
          </button>
        )}
      </div>

      <div className="relative">
        <div className="flex items-center gap-2 overflow-x-auto pb-1.5 pr-6 scrollbar-none snap-x-mandatory">
          <button
            type="button"
            aria-pressed={selectedTenant === ""}
            onClick={() => onSelectTenant("")}
            className={`shrink-0 min-h-[40px] px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-all cursor-pointer ${
              selectedTenant === ""
                ? "bg-slate-900 text-white shadow-xs"
                : "bg-slate-50 text-slate-700 border border-slate-200/80 hover:border-slate-300 hover:bg-slate-100"
            }`}
          >
            Semua Unit Prodi
          </button>

          {tenants.map((tenant) => {
            const isActive = selectedTenant === tenant.slug;
            return (
              <button
                key={tenant.id}
                type="button"
                aria-pressed={isActive}
                onClick={() => onSelectTenant(tenant.slug)}
                className={`shrink-0 min-h-[40px] px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-all cursor-pointer ${
                  isActive
                    ? "bg-slate-900 text-white shadow-xs"
                    : "bg-slate-50 text-slate-700 border border-slate-200/80 hover:border-slate-300 hover:bg-slate-100"
                }`}
              >
                {tenant.name}
              </button>
            );
          })}
        </div>
        <div className="pointer-events-none absolute inset-y-0 right-0 w-8 bg-gradient-to-l from-white to-transparent sm:hidden" />
      </div>
    </div>
  );
};
