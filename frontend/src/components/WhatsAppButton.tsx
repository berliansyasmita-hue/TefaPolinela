"use client";

import React from "react";

interface WhatsAppButtonProps {
  phone?: string;
  message?: string;
  label?: React.ReactNode;
  onClick?: () => void;
  className?: string;
  size?: "sm" | "md" | "lg";
}

export const WhatsAppButton: React.FC<WhatsAppButtonProps> = ({
  phone,
  message,
  label,
  onClick,
  className = "",
  size = "md",
}) => {
  const handleClick = (e: React.MouseEvent<HTMLButtonElement>) => {
    if (onClick) {
      onClick();
      return;
    }

    if (phone) {
      const cleanPhone = phone.replace(/[^0-9]/g, "");
      const formattedPhone = cleanPhone.startsWith("0")
        ? `62${cleanPhone.slice(1)}`
        : cleanPhone;

      const encodedMessage = message ? encodeURIComponent(message) : "";
      const waUrl = `https://wa.me/${formattedPhone}?text=${encodedMessage}`;
      window.open(waUrl, "_blank", "noopener,noreferrer");
    }
  };

  const sizeClasses = {
    sm: "px-3 py-1.5 text-xs gap-1.5 rounded-lg",
    md: "px-4 py-2 text-xs sm:text-sm gap-2 rounded-xl",
    lg: "px-5 py-3 text-sm sm:text-base gap-2.5 rounded-xl",
  };

  const iconSizes = {
    sm: "w-3.5 h-3.5",
    md: "w-4 h-4 sm:w-4.5 sm:h-4.5",
    lg: "w-5 h-5",
  };

  return (
    <button
      type="button"
      onClick={handleClick}
      className={`inline-flex items-center justify-center font-semibold bg-[#25D366] hover:bg-[#20bd5a] text-white shadow-xs hover:shadow-sm transition-all duration-200 cursor-pointer select-none active:scale-[0.98] ${sizeClasses[size]} ${className}`}
      aria-label="Pesan via WhatsApp"
    >
      {label ? (
        label
      ) : (
        <>
          <svg
            className={`${iconSizes[size]} fill-current shrink-0`}
            viewBox="0 0 24 24"
          >
            <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.007c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86.174.086.275.072.376-.044.101-.116.433-.506.549-.68.116-.173.231-.145.39-.086s1.011.477 1.184.564.289.13.332.202c.045.072.045.42-.099.825zm-3.392-12.416c-5.514 0-10 4.486-10 10 0 1.956.564 3.782 1.543 5.334l-1.636 5.981 6.166-1.618c1.488.875 3.226 1.378 5.083 1.378 5.514 0 10-4.486 10-10s-4.486-10-10-10z" />
          </svg>
          <span>Pesan via WhatsApp</span>
        </>
      )}
    </button>
  );
};
