"use client";

import React from "react";
import { Category } from "@/types";

interface CategoryFilterProps {
  categories: Category[];
  selectedCategory: string;
  onSelectCategory: (slug: string) => void;
}

export const CategoryFilter: React.FC<CategoryFilterProps> = ({
  categories,
  selectedCategory,
  onSelectCategory,
}) => {
  return (
    <div id="kategori" className="scroll-mt-24 space-y-2.5">
      <div className="flex items-center justify-between">
        <h3 className="text-xs font-bold uppercase tracking-wider text-slate-500 flex items-center gap-2">
          <svg className="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" strokeWidth="2">
            <path strokeLinecap="round" strokeLinejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
          </svg>
          <span>Kategori Produk</span>
        </h3>
        {selectedCategory && (
          <button
            type="button"
            onClick={() => onSelectCategory("")}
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
            aria-pressed={selectedCategory === ""}
            onClick={() => onSelectCategory("")}
            className={`shrink-0 min-h-[40px] px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-all cursor-pointer ${
              selectedCategory === ""
                ? "bg-emerald-700 text-white shadow-xs"
                : "bg-slate-50 text-slate-700 border border-slate-200/80 hover:border-slate-300 hover:bg-slate-100"
            }`}
          >
            Semua Kategori
          </button>

          {categories.map((cat) => {
            const isActive = selectedCategory === cat.slug;
            return (
              <button
                key={cat.id}
                type="button"
                aria-pressed={isActive}
                onClick={() => onSelectCategory(cat.slug)}
                className={`shrink-0 min-h-[40px] px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-all cursor-pointer ${
                  isActive
                    ? "bg-emerald-700 text-white shadow-xs"
                    : "bg-slate-50 text-slate-700 border border-slate-200/80 hover:border-slate-300 hover:bg-slate-100"
                }`}
              >
                {cat.name}
              </button>
            );
          })}
        </div>
        <div className="pointer-events-none absolute inset-y-0 right-0 w-8 bg-gradient-to-l from-white to-transparent sm:hidden" />
      </div>
    </div>
  );
};
