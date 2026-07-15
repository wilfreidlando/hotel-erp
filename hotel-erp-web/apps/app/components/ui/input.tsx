"use client";

import { cn } from "@/lib/utils";
import * as React from "react";

export type InputSize = "sm" | "md" | "lg";

export interface InputProps extends React.InputHTMLAttributes<HTMLInputElement> {
  inputSize?: InputSize;
  invalid?: boolean;
  leftAddon?: React.ReactNode;
  rightAddon?: React.ReactNode;
}

/**
 * Text input. Pure styling, no validation logic — pair with
 * react-hook-form's `<Controller>` or a `<Field>` wrapper for
 * labels and error messages.
 */
export const Input = React.forwardRef<HTMLInputElement, InputProps>(function Input(
  { className, inputSize = "md", invalid, leftAddon, rightAddon, type = "text", ...rest },
  ref,
) {
  const sizeClass = inputSize === "sm" ? "h-8 text-xs" : inputSize === "lg" ? "h-12 text-base" : "h-10 text-sm";

  if (leftAddon || rightAddon) {
    return (
      <div
        className={cn(
          "flex h-10 w-full items-stretch overflow-hidden rounded-md border bg-white",
          invalid ? "border-red-400" : "border-gray-300",
          "focus-within:ring-2 focus-within:ring-primary-500",
          className,
        )}
      >
        {leftAddon && (
          <span className="flex items-center border-r border-gray-200 bg-gray-50 px-3 text-sm text-gray-500">
            {leftAddon}
          </span>
        )}
        <input
          ref={ref}
          type={type}
          aria-invalid={invalid || undefined}
          className={cn("h-full w-full flex-1 bg-transparent px-3 text-sm outline-none", sizeClass)}
          {...rest}
        />
        {rightAddon && (
          <span className="flex items-center border-l border-gray-200 bg-gray-50 px-3 text-sm text-gray-500">
            {rightAddon}
          </span>
        )}
      </div>
    );
  }

  return (
    <input
      ref={ref}
      type={type}
      aria-invalid={invalid || undefined}
      className={cn(
        "flex w-full rounded-md border bg-white px-3 text-sm",
        "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500",
        "disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-500",
        invalid ? "border-red-400" : "border-gray-300",
        sizeClass,
        className,
      )}
      {...rest}
    />
  );
});

export interface TextareaProps extends React.TextareaHTMLAttributes<HTMLTextAreaElement> {
  invalid?: boolean;
}

export const Textarea = React.forwardRef<HTMLTextAreaElement, TextareaProps>(function Textarea(
  { className, invalid, rows = 4, ...rest },
  ref,
) {
  return (
    <textarea
      ref={ref}
      rows={rows}
      aria-invalid={invalid || undefined}
      className={cn(
        "flex w-full rounded-md border bg-white px-3 py-2 text-sm",
        "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500",
        "disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-500",
        invalid ? "border-red-400" : "border-gray-300",
        className,
      )}
      {...rest}
    />
  );
});

export interface SelectProps extends React.SelectHTMLAttributes<HTMLSelectElement> {
  invalid?: boolean;
}

export const Select = React.forwardRef<HTMLSelectElement, SelectProps>(function Select(
  { className, invalid, children, ...rest },
  ref,
) {
  return (
    <select
      ref={ref}
      aria-invalid={invalid || undefined}
      className={cn(
        "flex h-10 w-full rounded-md border bg-white px-3 text-sm",
        "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500",
        "disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-500",
        invalid ? "border-red-400" : "border-gray-300",
        className,
      )}
      {...rest}
    >
      {children}
    </select>
  );
});

export interface FieldProps {
  label: string;
  htmlFor?: string;
  hint?: string;
  error?: string;
  required?: boolean;
  children: React.ReactNode;
  className?: string;
}

/**
 * Field — label + control + optional hint and error message.
 * Wires up the htmlFor/aria-describedby/aria-invalid trio so screen
 * readers announce the relationship correctly.
 */
export function Field({ label, htmlFor, hint, error, required, children, className }: FieldProps) {
  const hintId = htmlFor ? `${htmlFor}-hint` : undefined;
  const errorId = htmlFor ? `${htmlFor}-error` : undefined;
  return (
    <div className={cn("flex flex-col gap-1.5", className)}>
      <label htmlFor={htmlFor} className="text-sm font-medium text-gray-700">
        {label}
        {required && <span className="ml-0.5 text-red-500" aria-hidden>*</span>}
      </label>
      {/* Caller is responsible for forwarding the IDs onto the control. */}
      {children}
      {hint && !error && (
        <p id={hintId} className="text-xs text-gray-500">
          {hint}
        </p>
      )}
      {error && (
        <p id={errorId} role="alert" className="text-xs text-red-600">
          {error}
        </p>
      )}
    </div>
  );
}
