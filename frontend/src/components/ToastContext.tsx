"use client";

import React, { createContext, useContext, useState, useCallback, useRef } from "react";
import Link from "next/link";

export type ToastType = "success" | "info" | "warning";

export interface ToastAction {
  label: string;
  href?: string;
  onClick?: () => void;
}

interface ToastItem {
  id: number;
  message: string;
  type: ToastType;
  action?: ToastAction;
}

interface ToastContextValue {
  showToast: (message: string, type?: ToastType, action?: ToastAction) => void;
}

const ToastContext = createContext<ToastContextValue | null>(null);

export const useToast = (): ToastContextValue => {
  const ctx = useContext(ToastContext);
  if (!ctx) {
    return { showToast: () => {} };
  }
  return ctx;
};

export const ToastProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [toasts, setToasts] = useState<ToastItem[]>([]);
  const nextId = useRef(1);

  const dismissToast = useCallback((id: number) => {
    setToasts((prev) => prev.filter((t) => t.id !== id));
  }, []);

  const showToast = useCallback(
    (message: string, type: ToastType = "success", action?: ToastAction) => {
      const id = nextId.current++;
      setToasts((prev) => [...prev.slice(-2), { id, message, type, action }]);
      setTimeout(() => {
        dismissToast(id);
      }, 3200);
    },
    [dismissToast]
  );

  const badgeStyle: Record<ToastType, string> = {
    success: "bg-emerald-900 text-white border-emerald-700",
    info: "bg-slate-900 text-white border-slate-700",
    warning: "bg-amber-900 text-amber-50 border-amber-700",
  };

  return (
    <ToastContext.Provider value={{ showToast }}>
      {children}

      {/* Accessible Live Region */}
      <div
        aria-live="polite"
        aria-atomic="true"
        className="fixed bottom-20 md:bottom-6 right-4 left-4 sm:left-auto sm:max-w-sm z-50 flex flex-col gap-2 pointer-events-none"
      >
        {toasts.map((toast) => (
          <div
            key={toast.id}
            role="status"
            className={`pointer-events-auto flex items-center justify-between gap-3 px-4 py-3 rounded-2xl border shadow-xl animate-fade-in-up text-xs sm:text-sm font-medium ${badgeStyle[toast.type]}`}
          >
            <span className="leading-snug">{toast.message}</span>
            <div className="flex items-center gap-2 shrink-0">
              {toast.action &&
                (toast.action.href ? (
                  <Link
                    href={toast.action.href}
                    onClick={() => dismissToast(toast.id)}
                    className="px-2.5 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white font-bold text-xs transition-colors"
                  >
                    {toast.action.label}
                  </Link>
                ) : (
                  <button
                    type="button"
                    onClick={() => {
                      toast.action?.onClick?.();
                      dismissToast(toast.id);
                    }}
                    className="px-2.5 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white font-bold text-xs transition-colors cursor-pointer"
                  >
                    {toast.action.label}
                  </button>
                ))}
              <button
                type="button"
                onClick={() => dismissToast(toast.id)}
                className="p-1 text-white/70 hover:text-white rounded-md cursor-pointer"
                aria-label="Tutup notifikasi"
              >
                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
              </button>
            </div>
          </div>
        ))}
      </div>
    </ToastContext.Provider>
  );
};
