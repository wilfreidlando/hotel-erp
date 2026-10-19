import * as React from "react";
import { cn } from "@hotel-erp/utils";
import { Tooltip } from "./tooltip";

type InputSize = "sm" | "md" | "lg";

const SIZES: Record<InputSize, string> = {
  sm: "h-8 text-xs px-3",
  md: "h-10 text-sm px-3.5",
  lg: "h-12 text-sm px-4",
};

export interface InputProps extends React.InputHTMLAttributes<HTMLInputElement> {
  invalid?: boolean;
  inputSize?: InputSize;
}

export const Input = React.forwardRef<HTMLInputElement, InputProps>(
  ({ className, invalid, inputSize = "md", ...rest }, ref) => {
    return (
      <input
        ref={ref}
        className={cn(
          "w-full rounded-control bg-canvas border text-ink-900 placeholder:text-ink-400",
          "transition-all duration-200 ease-elegant",
          "focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-canvas focus:ring-gold-500",
          "disabled:cursor-not-allowed disabled:opacity-50",
          invalid
            ? "border-ruby-500 focus:ring-ruby-500"
            : "border-ink-200 hover:border-ink-300",
          SIZES[inputSize],
          className,
        )}
        {...rest}
      />
    );
  },
);
Input.displayName = "Input";

export interface TextareaProps extends React.TextareaHTMLAttributes<HTMLTextAreaElement> {
  invalid?: boolean;
}

export const Textarea = React.forwardRef<HTMLTextAreaElement, TextareaProps>(
  ({ className, invalid, ...rest }, ref) => (
    <textarea
      ref={ref}
      className={cn(
        "w-full rounded-control bg-canvas border text-ink-900 placeholder:text-ink-400 px-3.5 py-2.5 text-sm",
        "transition-all duration-200 ease-elegant",
        "focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-canvas focus:ring-gold-500",
        "disabled:cursor-not-allowed disabled:opacity-50",
        invalid
          ? "border-ruby-500 focus:ring-ruby-500"
          : "border-ink-200 hover:border-ink-300",
        className,
      )}
      {...rest}
    />
  ),
);
Textarea.displayName = "Textarea";

export interface SelectProps extends React.SelectHTMLAttributes<HTMLSelectElement> {
  invalid?: boolean;
}

export const Select = React.forwardRef<HTMLSelectElement, SelectProps>(
  ({ className, invalid, children, ...rest }, ref) => (
    <select
      ref={ref}
      className={cn(
        "h-10 w-full rounded-control bg-canvas border text-ink-900 px-3.5 text-sm appearance-none",
        "transition-all duration-200 ease-elegant",
        "focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-canvas focus:ring-gold-500",
        "disabled:cursor-not-allowed disabled:opacity-50",
        invalid
          ? "border-ruby-500 focus:ring-ruby-500"
          : "border-ink-200 hover:border-ink-300",
        "bg-no-repeat bg-[right_0.75rem_center] bg-[length:1rem]",
        "bg-[url('data:image/svg+xml;charset=UTF-8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%2212%22%20height%3D%2212%22%20viewBox%3D%220%200%2024%2024%22%20fill%3D%22none%22%20stroke%3D%22%23737373%22%20stroke-width%3D%222%22%20stroke-linecap%3D%22round%22%20stroke-linejoin%3D%22round%22%3E%3Cpolyline%20points%3D%226%209%2012%2015%2018%209%22%3E%3C%2Fpolyline%3E%3C%2Fsvg%3E')]",
        className,
      )}
      {...rest}
    >
      {children}
    </select>
  ),
);
Select.displayName = "Select";

export interface FieldProps {
  label?: string;
  htmlFor?: string;
  error?: string;
  hint?: string;
  required?: boolean;
  optional?: boolean;
  className?: string;
  /**
   * D-096 — Bulle d'aide sur le label. Visible au survol/focus,
   * permet d'expliquer un terme technique (`penalty_type`,
   * `guarantee_type`, `free_age_threshold`, etc.) sans alourdir
   * la page. Voir aussi `Tooltip` primitive pour les cas où
   * l'explication doit être attachée à l'input directement.
   */
  tooltip?: string;
  children: React.ReactNode;
}

export function Field({
  label,
  htmlFor,
  error,
  hint,
  required,
  optional,
  tooltip,
  className,
  children,
}: FieldProps) {
  return (
    <div className={cn("flex flex-col gap-1.5", className)}>
      {label && (
        <label
          htmlFor={htmlFor}
          className="flex items-center justify-between text-xs font-medium uppercase tracking-wider text-ink-600"
        >
          <span className="flex items-center gap-1.5">
            {label}
            {required && <span className="text-ruby-500 ml-0.5">*</span>}
            {tooltip && (
              <Tooltip description={tooltip}>
                <span
                  className="inline-flex h-4 w-4 cursor-help items-center justify-center rounded-full bg-ink-100 text-[10px] font-normal normal-case text-ink-600"
                  aria-label={`Aide sur ${label}`}
                >
                  ?
                </span>
              </Tooltip>
            )}
          </span>
          {optional && (
            <span className="text-ink-400 normal-case tracking-normal">Optionnel</span>
          )}
        </label>
      )}
      {children}
      {hint && !error && (
        <p className="text-xs text-ink-500 leading-relaxed">{hint}</p>
      )}
      {error && (
        <p className="flex items-center gap-1.5 text-xs text-ruby-600" role="alert">
          <span className="inline-block h-1 w-1 rounded-full bg-ruby-500" aria-hidden />
          {error}
        </p>
      )}
    </div>
  );
}
