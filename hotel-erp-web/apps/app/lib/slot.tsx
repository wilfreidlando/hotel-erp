"use client";

import * as React from "react";
import { cn } from "@/lib/utils";

/**
 * Minimal Slot implementation — Radix-style.
 *
 * Renders its child element with the props from the Slot itself merged in.
 * Used to build a polymorphic Button that can render as a Next.js <Link>
 * while keeping its styling.
 */
export const Slot = React.forwardRef<HTMLElement, React.HTMLAttributes<HTMLElement> & { children?: React.ReactNode }>(
  function Slot({ children, ...slotProps }, forwardedRef) {
    if (!React.isValidElement(children)) {
      return null;
    }

    const childProps = (children.props ?? {}) as React.HTMLAttributes<HTMLElement> & {
      className?: string;
    };

    // Merge classNames
    const mergedProps: React.HTMLAttributes<HTMLElement> = {
      ...slotProps,
      ...childProps,
      className: cn(slotProps.className, childProps.className),
    };

    // Merge refs
    const childPropsAny = children.props as Record<string, unknown> | undefined;
    const childRef = childPropsAny?.ref as React.Ref<HTMLElement> | undefined;
    (mergedProps as Record<string, unknown>).ref =
      forwardedRef && childRef
        ? composeRefs(forwardedRef, childRef)
        : forwardedRef ?? childRef;

    return React.cloneElement(children, mergedProps);
  },
);

function composeRefs<T>(...refs: (React.Ref<T> | undefined)[]): React.RefCallback<T> {
  return (node: T | null) => {
    for (const ref of refs) {
      if (!ref) continue;
      if (typeof ref === "function") {
        ref(node);
      } else {
        (ref as React.MutableRefObject<T | null>).current = node;
      }
    }
  };
}
