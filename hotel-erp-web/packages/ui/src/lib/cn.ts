import { type ClassValue, clsx } from "clsx";
import { twMerge } from "tailwind-merge";

/** Standard Tailwind class merger used by every component. */
export function cn(...inputs: ClassValue[]): string {
  return twMerge(clsx(inputs));
}
